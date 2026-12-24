<?php

namespace Modules\FreemiusLite;

use App\Conversation;
use App\Option;
use Illuminate\Http\Request;

class Controller extends \Illuminate\Routing\Controller
{
    const KEY = 'freemiuslite_products';

    public static function names()
    {
        abort_unless(auth()->check(), 403);
        return array_column(Option::get(self::KEY, []), 'name', 'id');
    }

    public function save(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $products = Option::get(self::KEY, []);
        $id = $request->post('product');
        $name = $request->post('name');
        $token = $request->post('credential');
        $request->request->remove('credential');
        $back = redirect()->route('settings', ['section' => 'freemiuslite']);
        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,17}$/D', $id)) {
            return $back->with('fml_error', 'Enter a numeric product ID.');
        }
        if ($request->post('remove') === '1') {
            unset($products[$id]);
        } else {
            $new = $request->post('new') === '1';
            if ($new === isset($products[$id]) || !is_string($name) || !trim($name) || strlen($name) > 150) {
                return $back->with('fml_error', 'Check the product name and ID. IDs must be unique.');
            }
            if (!$new && ($token === null || $token === '')) {
                $encrypted = $products[$id]['encrypted'];
            } elseif (is_string($token) && preg_match('/^[!-~]{1,4096}$/D', $token)) {
                $encrypted = encrypt($token);
            } else {
                return $back->with('fml_error', 'Enter the token without spaces or the Bearer prefix.');
            }
            $products[$id] = ['id' => $id, 'name' => trim($name), 'encrypted' => $encrypted];
        }
        if ($products) {
            Option::set(self::KEY, $products);
        } else {
            Option::remove(self::KEY);
        }
        return $back->with('fml_saved', true);
    }

    public function status(Request $request, $conversationId, $productId)
    {
        $conversation = Conversation::findOrFail($conversationId);
        abort_unless(auth()->user()->can('view', $conversation), 403);
        $products = Option::get(self::KEY, []);
        abort_unless(isset($products[$productId]), 404);
        $product = $products[$productId];
        $customer = $conversation->customer;
        $emails = $customer ? array_unique(array_map('trim', $customer->getEmailsAsArray())) : [];
        sort($emails);
        $key = 'fml1:'.hash('sha256', serialize([$product, $conversation->customer_id, $emails]));
        try {
            if ($request->query('refresh') === '1') {
                \Cache::forget($key);
            }
            $accounts = \Cache::remember($key, 15, function () use ($product, $emails) {
                $client = new Client($product['id'], decrypt($product['encrypted']));
                return $client->lookup($emails);
            });
            $data = $accounts ? ['html' => view('freemiuslite::accounts', compact('productId', 'accounts'))->render()] : ['empty' => true];
        } catch (\Throwable $error) {
            $data = ['error' => $error->getCode() === 429 ? 'Freemius rate limit reached. Try later.' : 'Freemius lookup failed. Try again or check product settings.'];
        }
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
