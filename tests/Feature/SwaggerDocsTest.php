<?php

namespace Tests\Feature;

use Tests\TestCase;

class SwaggerDocsTest extends TestCase
{
    /**
     * Test Swagger UI documentation route is accessible.
     */
    public function test_swagger_ui_endpoint_is_accessible(): void
    {
        $response = $this->get('/api/documentation');

        $response->assertStatus(200);
        $response->assertSee('Swagger UI');
    }

    /**
     * Test parsed Swagger JSON documentation is accessible.
     */
    public function test_swagger_json_endpoint_is_accessible(): void
    {
        $response = $this->get('/docs');

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/json');
        
        $json = $response->json();
        
        $this->assertArrayHasKey('openapi', $json);
        $this->assertArrayHasKey('info', $json);
        $this->assertEquals('Inventory Management System API', $json['info']['title']);
        $this->assertEquals('1.0.0', $json['info']['version']);
        $this->assertArrayHasKey('paths', $json);
    }
}
