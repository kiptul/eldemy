<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_loads_with_a_fresh_database(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
