<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        /*
         * Docker Compose mengekspor environment runtime (mis. APP_ENV=local)
         * ke $_SERVER. PHPUnit hanya menimpa $_ENV dan putenv, sedangkan
         * Laravel membaca $_SERVER lebih dulu. Sinkronkan agar konfigurasi
         * pengujian di phpunit.xml benar-benar berlaku.
         */
        foreach ($_ENV as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $_SERVER[$key] = $value;
            }
        }

        parent::setUp();
    }
}
