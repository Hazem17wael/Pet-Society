<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure Passport has the required keys + personal access clients for `createToken()`
        // and `auth:api` tests, especially when using an in-memory database.
        $this->artisan('passport:install', ['--force' => true]);
    }
}

