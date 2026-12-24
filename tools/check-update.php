<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

function manifest($json)
{
    $data = json_decode($json, true);
    if (($data['alias'] ?? '') !== 'freemiuslite' || ($data['name'] ?? '') !== 'Glue for Freemius and Freescout'
        || !preg_match('/^\d+\.\d+\.\d+$/D', $data['version'] ?? '')
        || !preg_match('/^\d+\.\d+\.\d+$/D', $data['requiredAppVersion'] ?? '')) {
        throw new RuntimeException('Invalid release manifest');
    }
    return $data;
}

function checkRelease()
{
    $file = 'Modules/FreemiusLite/module.json';
    $local = manifest(file_get_contents($file));
    $url = 'https://github.com/WebberZone/FreemFS/releases/latest/download/module.json';
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FAILONERROR => true,
    ]);
    $body = curl_exec($curl);
    if ($body === false) {
        throw new RuntimeException('Release check failed, curl code '.curl_errno($curl));
    }
    $release = manifest($body);
    if (version_compare($release['version'], $local['version'], '<=')) {
        echo 'Current '.$local['version'].PHP_EOL;
        return;
    }

    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    if (!App\Module::isActive('freemiuslite') || !config('app.curl_ssl_verifypeer')
        || version_compare(config('app.version'), $release['requiredAppVersion'], '<')) {
        throw new RuntimeException('Check module activation, HTTPS verification and FreeScout version');
    }
    if ($kernel->call('freescout:module-update', ['module_alias' => 'freemiuslite']) !== 0
        || version_compare(manifest(file_get_contents($file))['version'], $release['version'], '<')
        || !App\Module::where('alias', 'freemiuslite')->where('active', 1)->exists()) {
        throw new RuntimeException('Update failed. Check Manage > Modules');
    }
    echo 'Updated from '.$local['version'].' to '.manifest(file_get_contents($file))['version'].PHP_EOL;
}

try {
    checkRelease();
} catch (Throwable $error) {
    fwrite(STDERR, 'FreemFS check failed: '.($error instanceof RuntimeException ? $error->getMessage() : get_class($error)).PHP_EOL);
    exit(1);
}
