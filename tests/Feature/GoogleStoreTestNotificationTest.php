<?php

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

it('accepts an authenticated Play test notification while checkout is disabled', function () {
    $audience = 'https://fixture.example.test/api/v1/store-events/google';
    $email = 'cozy-billing-events@fixture.iam.gserviceaccount.com';
    config([
        'launch.billing_enabled' => false,
        'launch.google.package_name' => 'org.cozyhealth.app',
        'launch.google.webhook_audience' => $audience,
        'launch.google.webhook_email' => $email,
    ]);
    Http::fake();
    $options = [
        'private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048,
        'config' => __DIR__.'/../Fixtures/openssl.cnf',
    ];
    $key = openssl_pkey_new($options);
    expect($key)->not->toBeFalse();
    expect(openssl_pkey_export($key, $privateKey, null, $options))->toBeTrue();
    Cache::put('store:google:oidc-certs', ['test-key' => openssl_pkey_get_details($key)['key']], 300);
    $token = fn (string $address) => JWT::encode([
        'iss' => 'https://accounts.google.com', 'aud' => $audience,
        'email' => $address, 'email_verified' => true, 'exp' => time() + 60,
    ], $privateKey, 'RS256', 'test-key');
    $send = fn (array $notification, string $address) => $this->withToken($token($address))
        ->postJson('/api/v1/store-events/google', [
            'message' => ['data' => base64_encode(json_encode($notification, JSON_THROW_ON_ERROR))],
        ]);
    $test = ['packageName' => 'org.cozyhealth.app', 'testNotification' => ['version' => '1.0']];
    $send($test, $email)->assertNoContent();
    $send($test, 'different@example.test')->assertUnauthorized();
    $send(array_replace($test, ['packageName' => 'org.example.other']), $email)->assertForbidden();
    $send($test + ['subscriptionNotification' => ['purchaseToken' => 'synthetic']], $email)->assertServiceUnavailable();
    Http::assertNothingSent();
});
