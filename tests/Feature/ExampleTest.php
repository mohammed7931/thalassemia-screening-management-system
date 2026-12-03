<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_public_api_health_endpoint(): void
    {
        $this->getJson('/api/test')->assertOk()->assertJsonPath('status', 'success');
    }
}
