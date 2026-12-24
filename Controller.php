<?php

namespace Modules\FreemFS;

use App\Conversation;
use App\Option;
use Illuminate\Http\Request;

class Controller extends \Illuminate\Routing\Controller
{
    const KEY = 'freemfs_products';

    public static function names()
    {
        abort_unless(auth()->check(), 403);
        $active = array_filter(Option::get(self::KEY, []), function ($product) {
            return !empty($product['encrypted']);
        });
        return array_column($active, 'name', 'id');
    }

    public static function settingsRows()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $rows = [];
        foreach (Option::get(self::KEY, []) as $product) {
            $rows[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'configured' => !empty($product['encrypted']),
            ];
        }
        return $rows;
    }

    public static function revision()
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        return hash_hmac('sha256', serialize(Option::get(self::KEY, [])), config('app.key'));
    }

    public function save(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $rows = $request->post('products', []);
        $request->request->remove('products');
        $back = redirect()->route('settings', ['section' => 'freemfs']);
        if (!is_array($rows) || $request->post('complete') !== '1') {
            return $back->with('freemfs_error', 'Incomplete form. Reload the page and try again.');
        }
        $revision = $request->post('revision');
        if (!is_string($revision) || !hash_equals(self::revision(), $revision)) {
            return $back->with('freemfs_error', 'Products changed since you opened this page. Review the latest settings and try again.');
        }
        $products = Option::get(self::KEY, []);
        $seen = [];
        foreach ($rows as $row) {
            $id = $row['id'] ?? null;
            $name = $row['name'] ?? null;
            $token = $row['credential'] ?? '';
            if (!is_array($row) || !is_string($id) || !preg_match('/^[1-9][0-9]{0,17}$/D', $id)
                || isset($seen[$id]) || isset($products[$id]) !== (($row['original'] ?? '') === $id)) {
                return $back->with('freemfs_error', 'Use unique numeric product IDs. Reload if another administrator changed this list.');
            }
            $seen[$id] = true;
            if (($row['remove'] ?? '') === '1') {
                unset($products[$id]);
                continue;
            }
            if (!is_string($name) || trim($name) === '' || mb_strlen($name) > 150) {
                return $back->with('freemfs_error', 'Enter a product name of up to 150 characters.');
            }
            $encrypted = $products[$id]['encrypted'] ?? null;
            if ($token !== '') {
                if (!is_string($token) || !preg_match('/^[!-~]{1,4096}$/D', $token)) {
                    return $back->with('freemfs_error', 'Enter tokens without spaces or the Bearer prefix.');
                }
                $encrypted = encrypt($token);
            }
            $products[$id] = ['id' => $id, 'name' => trim($name), 'encrypted' => $encrypted];
        }
        if ($products) {
            Option::set(self::KEY, $products);
        } else {
            Option::remove(self::KEY);
        }
        return $back->with('freemfs_saved', true);
    }

    public function status(Request $request, $conversationId, $productId)
    {
        $conversation = Conversation::findOrFail($conversationId);
        abort_unless(auth()->user()->can('view', $conversation), 403);
        $products = Option::get(self::KEY, []);
        abort_unless(!empty($products[$productId]['encrypted']), 404);
        $product = $products[$productId];
        $customer = $conversation->customer;
        $emails = $customer ? array_unique(array_map('trim', $customer->getEmailsAsArray())) : [];
        sort($emails);
        $key = 'freemfs1:'.hash('sha256', serialize([$product, $conversation->customer_id, $emails]));
        try {
            if ($request->query('refresh') === '1') {
                \Cache::forget($key);
            }
            $accounts = \Cache::remember($key, 24 * 60, function () use ($product, $emails) {
                $client = new Client($product['id'], decrypt($product['encrypted']));
                return $client->lookup($emails);
            });
            $data = $accounts ? ['html' => view('freemfs::accounts', compact('productId', 'accounts'))->render()] : ['empty' => true];
        } catch (\Throwable $error) {
            $data = ['error' => $error->getCode() === 429 ? 'Freemius rate limit reached. Try later.' : 'Freemius lookup failed. Try again or check product settings.'];
        }
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
