<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_redirects_guest_to_login_page(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));

        $this->get('/login')->assertOk()->assertSee('DELIVERA');
    }
}
