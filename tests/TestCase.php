<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private static ?string $licensePrivateKey = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (self::$licensePrivateKey === null) {
            $keyPair = openssl_pkey_new([
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
            ]);
            openssl_pkey_export($keyPair, self::$licensePrivateKey);
        }

        config([
            'central.private_key' => self::$licensePrivateKey,
            'central.private_key_path' => '/path/tidak/ada/private.key',
            'netsight.private_key' => self::$licensePrivateKey,
            'netsight.private_key_path' => '/path/tidak/ada/private.key',
        ]);
    }
}
