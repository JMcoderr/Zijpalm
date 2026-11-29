<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

it('only uses forwarded request details from a configured proxy', function () {
    Route::get('/_test/proxy', fn (Request $request) => [
        'host' => $request->getHost(),
        'secure' => $request->isSecure(),
        'ip' => $request->ip(),
    ]);

    $headers = [
        'X-Forwarded-Host' => 'zijpalm.example.test',
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-For' => '203.0.113.10',
    ];

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
        ->get('http://origin.example.test/_test/proxy', $headers)
        ->assertExactJson(['host' => 'origin.example.test', 'secure' => false, 'ip' => '192.0.2.10']);

    config(['trustedproxy.proxies' => ['192.0.2.10']]);

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.11'])
        ->get('http://origin.example.test/_test/proxy', $headers)
        ->assertExactJson(['host' => 'origin.example.test', 'secure' => false, 'ip' => '192.0.2.11']);

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
        ->get('http://origin.example.test/_test/proxy', $headers)
        ->assertExactJson(['host' => 'zijpalm.example.test', 'secure' => true, 'ip' => '203.0.113.10']);
});
