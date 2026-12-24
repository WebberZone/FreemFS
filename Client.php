<?php

namespace Modules\FreemiusLite;

use RuntimeException;

class Client
{
    private $product;
    private $token;
    private $deadline;

    public function __construct($product, $token)
    {
        $this->product = self::id($product);
        if (!is_string($token) || !preg_match('/^[!-~]{1,4096}$/D', $token)) {
            throw new RuntimeException();
        }
        $this->token = $token;
    }

    private static function id($value)
    {
        if ((!is_string($value) && !is_int($value)) || !preg_match('/^[1-9][0-9]*$/D', (string) $value)) {
            throw new RuntimeException();
        }
        return (string) $value;
    }

    protected function get($url, $timeout)
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_HTTPGET => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 1000,
            CURLOPT_TIMEOUT_MS => $timeout,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer '.$this->token],
        ]);
        $body = curl_exec($curl);
        return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $body];
    }

    private function collect($path, $fields, $query = [])
    {
        $key = basename($path);
        $rows = [];
        for ($offset = 0; $offset < 5000; $offset += 50) {
            $params = ['fields' => $fields] + $query;
            if ($key !== 'plans') {
                $params += ['count' => 50, 'offset' => $offset];
            }
            $url = "https://api.freemius.com/v1/products/{$this->product}/$path.json?".http_build_query($params);
            $remaining = (int) (1000 * ($this->deadline - microtime(true)));
            if ($remaining <= 0) {
                throw new RuntimeException();
            }
            list($code, $body) = $this->get($url, min(3000, $remaining));
            if ($code !== 200 || !is_string($body)) {
                throw new RuntimeException('', $code);
            }
            $data = json_decode($body);
            if (!isset($data->$key) || !is_array($data->$key) || isset($data->error)) {
                throw new RuntimeException();
            }
            foreach ($data->$key as $row) {
                $rows[self::id($row->id ?? null)] = $row;
            }
            if ($key === 'plans' || count($data->$key) < 50) {
                return $rows;
            }
        }
        throw new RuntimeException();
    }

    public function lookup(array $emails)
    {
        $this->deadline = microtime(true) + 12;
        $users = [];
        foreach ($emails as $email) {
            $email = trim($email);
            if ($email === '') {
                continue;
            }
            foreach ($this->collect('users', 'id,email', ['email' => $email]) as $id => $user) {
                if (!is_string($user->email ?? null)) {
                    throw new RuntimeException();
                }
                if (strcasecmp($email, $user->email) === 0) {
                    $users[$id] = $email;
                }
            }
        }
        $accounts = [];
        $plans = null;
        foreach ($users as $id => $email) {
            $licenses = $this->collect("users/$id/licenses", 'id,plan_id,expiration,is_cancelled,activated,activated_local,quota');
            $subs = $this->collect("users/$id/subscriptions", 'id,license_id,plan_id,canceled_at,next_payment,billing_cycle');
            if ($plans === null && ($licenses || $subs)) {
                $plans = $this->collect('plans', 'id,title,name');
            }
            $items = [];
            foreach ($licenses as $lid => $license) {
                if (!property_exists($license, 'expiration') || !isset($license->is_cancelled, $license->activated)) {
                    throw new RuntimeException();
                }
                $expiry = $license->expiration;
                $date = self::expiry($expiry);
                $status = $license->is_cancelled ? 'Cancelled' : ($date && $date->getTimestamp() <= time() ? 'Expired' : 'Active');
                $sites = (int) $license->activated;
                if (isset($license->quota)) {
                    $sites .= ' of '.(int) $license->quota;
                }
                $items[$lid] = [
                    'plan' => self::plan($plans, $license),
                    'status' => $status,
                    'expiry' => $date ? $date->format('Y-m-d') : 'Lifetime',
                    'sites' => $sites,
                    'local' => (int) ($license->activated_local ?? 0),
                    'subscriptions' => [],
                ];
            }
            foreach ($subs as $sid => $sub) {
                $lid = $sub->license_id ?? null;
                if (!$lid || !isset($items[$lid])) {
                    $lid = 'sub'.$sid;
                    $items[$lid] = ['plan' => self::plan($plans, $sub), 'subscriptions' => []];
                }
                $cycle = $sub->billing_cycle ?? -1;
                $renewal = !empty($sub->canceled_at) ? 'Cancelled' :
                    (!empty($sub->next_payment) ? 'Renewing' : (property_exists($sub, 'next_payment') ? 'Cancelled' : 'Unknown'));
                $items[$lid]['subscriptions'][] = $renewal.' · '.([0 => 'Lifetime', 1 => 'Monthly', 12 => 'Annual'][$cycle] ?? 'Unknown billing cycle');
            }
            $accounts[] = compact('id', 'email', 'items');
        }
        return $accounts;
    }

    private static function expiry($value)
    {
        if ($value === null) {
            return null;
        }
        if (!is_string($value) || !preg_match('/^\d{4}-\d\d-\d\d[ T]\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)?$/D', $value)) {
            throw new RuntimeException();
        }
        $date = new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
        $errors = \DateTimeImmutable::getLastErrors();
        if ($errors && ($errors['warning_count'] || $errors['error_count'])) {
            throw new RuntimeException();
        }
        return $date;
    }

    private static function plan($plans, $record)
    {
        $id = self::id($record->plan_id ?? null);
        return $plans[$id]->title ?? $plans[$id]->name ?? 'Plan #'.$id;
    }
}
