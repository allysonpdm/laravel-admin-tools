<?php

namespace Grupo3RN\AdminToolsLibrary\Tests\Unit\Registry;

use PHPUnit\Framework\TestCase;
use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Exceptions\InvalidToolException;

class ToolTest extends TestCase
{
    public function test_create_tool_with_make(): void
    {
        $tool = Tool::make([
            'id' => 'telescope',
            'name' => 'Telescope',
            'description' => 'Monitor requests',
            'icon' => '🔭',
            'url' => '/telescope',
        ]);

        $this->assertEquals('telescope', $tool->id);
        $this->assertEquals('Telescope', $tool->name);
        $this->assertEquals('Monitor requests', $tool->description);
        $this->assertEquals('🔭', $tool->icon);
        $this->assertEquals('/telescope', $tool->url);
        $this->assertTrue($tool->enabled);
        $this->assertNull($tool->package);
        $this->assertEmpty($tool->metadata);
    }

    public function test_create_tool_with_all_fields(): void
    {
        $tool = Tool::make([
            'id' => 'telescope',
            'name' => 'Telescope',
            'description' => 'Monitor requests',
            'icon' => '🔭',
            'url' => '/telescope',
            'enabled' => false,
            'package' => 'laravel/telescope',
            'metadata' => ['version' => '5.16'],
        ]);

        $this->assertEquals('telescope', $tool->id);
        $this->assertFalse($tool->enabled);
        $this->assertEquals('laravel/telescope', $tool->package);
        $this->assertArrayHasKey('version', $tool->metadata);
    }

    public function test_tool_is_readonly(): void
    {
        $tool = Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => '/test',
        ]);

        $this->expectException(\Error::class);
        $tool->id = 'changed';
    }

    public function test_is_enabled_method(): void
    {
        $enabled = Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => '/test',
            'enabled' => true,
        ]);

        $disabled = Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => '/test',
            'enabled' => false,
        ]);

        $this->assertTrue($enabled->isEnabled());
        $this->assertFalse($disabled->isEnabled());
    }

    public function test_get_package_method(): void
    {
        $tool = Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => '/test',
            'package' => 'vendor/package',
        ]);

        $this->assertEquals('vendor/package', $tool->getPackage());
    }

    public function test_to_array_method(): void
    {
        $data = [
            'id' => 'test',
            'name' => 'Test',
            'description' => 'Test description',
            'icon' => '🧪',
            'url' => '/test',
            'enabled' => true,
            'package' => 'vendor/package',
            'metadata' => ['key' => 'value'],
        ];

        $tool = Tool::make($data);
        $array = $tool->toArray();

        $this->assertEquals($data, $array);
    }

    public function test_reject_empty_id(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => '',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => '/test',
        ]);
    }

    public function test_reject_invalid_id_format(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => 'test@invalid#id',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => '/test',
        ]);
    }

    public function test_reject_id_too_long(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => str_repeat('a', 101),
            'name' => 'Test',
            'icon' => '🧪',
            'url' => '/test',
        ]);
    }

    public function test_reject_empty_name(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => 'test',
            'name' => '',
            'icon' => '🧪',
            'url' => '/test',
        ]);
    }

    public function test_reject_name_too_long(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => 'test',
            'name' => str_repeat('a', 201),
            'icon' => '🧪',
            'url' => '/test',
        ]);
    }

    public function test_reject_invalid_url(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => 'not-a-url',
        ]);
    }

    public function test_reject_javascript_url(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => 'javascript:alert("XSS")',
        ]);
    }

    public function test_reject_data_url(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => 'data:text/html,<script>alert("XSS")</script>',
        ]);
    }

    public function test_reject_url_too_long(): void
    {
        $this->expectException(InvalidToolException::class);
        Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => 'http://example.com/' . str_repeat('a', 500),
        ]);
    }

    public function test_valid_id_formats(): void
    {
        $validIds = ['test', 'test-id', 'test_id', 'TEST', 'Test123'];

        foreach ($validIds as $id) {
            $tool = Tool::make([
                'id' => $id,
                'name' => 'Test',
                'icon' => '🧪',
                'url' => '/test',
            ]);

            $this->assertEquals($id, $tool->id);
        }
    }

    public function test_default_values(): void
    {
        $tool = Tool::make([
            'id' => 'test',
            'name' => 'Test',
            'icon' => '🧪',
            'url' => '/test',
        ]);

        $this->assertTrue($tool->enabled);
        $this->assertNull($tool->package);
        $this->assertEmpty($tool->metadata);
        $this->assertEquals('', $tool->description);
        $this->assertEquals('🛠️', Tool::make(['id' => 'test', 'name' => 'Test', 'url' => '/test'])->icon);
    }
}
