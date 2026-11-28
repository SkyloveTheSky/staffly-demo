<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_disabled_outside_demo_mode(): void
    {
        config(['demo.enabled' => false]);

        $this->get('/register')->assertNotFound();
    }
}
