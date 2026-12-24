<?php

namespace Modules\FreemiusLite;

if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__.'/../Client.php';

class FakeClient extends Client
{
    public $requests = [];
    public $responses = [];

    public function __construct($product, $responses)
    {
        parent::__construct($product, 'fake');
        $this->responses = $responses;
    }

    protected function get($url, $timeout)
    {
        $this->requests[] = $url;
        if (!$this->responses || $timeout > 3000 || $timeout < 1) {
            throw new \LogicException('Unexpected request');
        }
        $response = array_shift($this->responses);
        return is_int($response) ? [$response, 'private failure details'] : [200, json_encode($response)];
    }
}

function check($condition, $name)
{
    if (!$condition) {
        throw new \LogicException($name);
    }
    echo "OK $name\n";
}

$email = 'a+test@example.org';
$users = ['users' => [['id' => 7, 'email' => $email]]];
$empty = ['users' => []];
$client = new FakeClient(1, [$empty]);
check($client->lookup([$email]) === [], 'no user');
$licenses = ['licenses' => [['id' => 8, 'plan_id' => 5, 'expiration' => '2020-01-01 00:00:00',
    'is_cancelled' => false, 'activated' => 2, 'activated_local' => 1, 'quota' => 4, 'secret_key' => 'sensitive']]];
$subscriptions = ['subscriptions' => [['id' => 9, 'license_id' => 8, 'billing_cycle' => 12,
    'canceled_at' => '2019-02-01', 'next_payment' => null]]];
$results = [];
foreach ([12 => 'Basic', 34 => 'Pro'] as $product => $title) {
    $client = new FakeClient($product, [$empty, $users, $licenses, $subscriptions, ['plans' => [['id' => 5, 'title' => $title]]]]);
    $result = $client->lookup(['other@example.org', $email]);
    $results[] = $result[0]['items'][8];
    check(strpos($client->requests[1], "/products/$product/users.json?") !== false &&
        strpos($client->requests[1], 'email=a%2Btest%40example.org') !== false &&
        strpos($client->requests[2], '/users/7/licenses.json') !== false, "secondary address for $product");
    check(strpos(json_encode($result), 'sensitive') === false, 'exclude licence secrets');
}
check(array_column($results, 'plan') === ['Basic', 'Pro'], 'several products');
check($results[0]['status'] === 'Expired' && $results[0]['expiry'] === '2020-01-01', 'expired licence');
check($results[0]['subscriptions'] === ['Cancelled · Annual'], 'cancelled subscription');
check($results[0]['sites'] === '2 of 4' && $results[0]['local'] === 1, 'activations');
$first = [];
for ($i = 10; $i < 60; $i++) {
    $first[] = ['id' => $i, 'email' => 'different@example.org'];
}
$client = new FakeClient(1, [['users' => $first], $users, ['licenses' => []], ['subscriptions' => []]]);
check(count($client->lookup([$email])) === 1 && strpos($client->requests[1], 'offset=50') !== false, 'pagination and exact match');
foreach ([429, 503, 401, 0, 302, ['error' => 'denied'], ['users' => null]] as $failure) {
    $client = new FakeClient(1, [$failure]);
    try {
        $client->lookup([$email]);
        throw new \LogicException('Failure treated as success');
    } catch (\RuntimeException $error) {
        check($error->getCode() === (is_int($failure) ? $failure : 0) && $error->getMessage() === '', 'safe failure '.json_encode($failure));
    }
}
$client = new FakeClient(1, []);
check($client->lookup([' ', '']) === [] && !$client->requests, 'skip blank addresses');
foreach (['', 'tomorrow', '2025-02-30 00:00:00'] as $bad) {
    $licenses['licenses'][0]['expiration'] = $bad;
    $client = new FakeClient(1, [$users, $licenses, $subscriptions, ['plans' => []]]);
    try {
        $client->lookup([$email]);
        throw new \LogicException('Invalid date accepted');
    } catch (\RuntimeException $error) {
        check(true, 'invalid expiry rejected '.json_encode($bad));
    }
}
