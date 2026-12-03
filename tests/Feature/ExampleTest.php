<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_root_redirects_to_dashboard(): void
    {
        $response = $this->get('/');

        // '/' diarahkan ke dashboard (lalu ke login bila belum masuk).
        $response->assertRedirect('/dashboard');
    }
}
