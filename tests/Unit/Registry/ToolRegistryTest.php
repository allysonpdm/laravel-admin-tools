<?php

namespace Grupo3RN\AdminToolsLibrary\Tests\Unit\Registry;

use PHPUnit\Framework\TestCase;
use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

class ToolRegistryTest extends TestCase
{
    private ToolRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new ToolRegistry();
    }

    public function test_register_single_tool(): void
    {
        $tool = Tool::make([
            'id' => 'telescope',
            'name' => 'Telescope',
            'icon' => '🔭',
            'url' => '/telescope',
        ]);

        $this->registry->register($tool);

        $this->assertTrue($this->registry->has('telescope'));
        $this->assertEquals($tool, $this->registry->get('telescope'));
    }

    public function test_register_multiple_tools(): void
    {
        $tools = [
            Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1']),
            Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2']),
            Tool::make(['id' => 'tool3', 'name' => 'Tool 3', 'icon' => '3️⃣', 'url' => '/tool3']),
        ];

        $this->registry->registerMany($tools);

        $this->assertEquals(3, $this->registry->count());
        $this->assertTrue($this->registry->has('tool1'));
        $this->assertTrue($this->registry->has('tool2'));
        $this->assertTrue($this->registry->has('tool3'));
    }

    public function test_get_all_tools(): void
    {
        $tool1 = Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1']);
        $tool2 = Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2']);

        $this->registry->register($tool1);
        $this->registry->register($tool2);

        $all = $this->registry->all();

        $this->assertCount(2, $all);
        $this->assertInstanceOf(\Grupo3RN\AdminToolsLibrary\Registry\ToolCollection::class, $all);
    }

    public function test_get_nonexistent_tool_returns_null(): void
    {
        $this->assertNull($this->registry->get('nonexistent'));
    }

    public function test_has_returns_false_for_nonexistent(): void
    {
        $this->assertFalse($this->registry->has('nonexistent'));
    }

    public function test_unregister_tool(): void
    {
        $tool = Tool::make(['id' => 'test', 'name' => 'Test', 'icon' => '🧪', 'url' => '/test']);

        $this->registry->register($tool);
        $this->assertTrue($this->registry->has('test'));

        $this->registry->unregister('test');
        $this->assertFalse($this->registry->has('test'));
    }

    public function test_clear_all_tools(): void
    {
        $tools = [
            Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1']),
            Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2']),
        ];

        $this->registry->registerMany($tools);
        $this->assertEquals(2, $this->registry->count());

        $this->registry->clear();
        $this->assertEquals(0, $this->registry->count());
    }

    public function test_register_overwrites_existing(): void
    {
        $tool1 = Tool::make(['id' => 'test', 'name' => 'Test 1', 'icon' => '1️⃣', 'url' => '/test1']);
        $tool2 = Tool::make(['id' => 'test', 'name' => 'Test 2', 'icon' => '2️⃣', 'url' => '/test2']);

        $this->registry->register($tool1);
        $this->assertEquals('Test 1', $this->registry->get('test')->name);

        $this->registry->register($tool2);
        $this->assertEquals('Test 2', $this->registry->get('test')->name);
        $this->assertEquals(1, $this->registry->count());
    }

    public function test_auto_discovery_enabled_by_default(): void
    {
        $this->assertTrue($this->registry->isAutoDiscoveryEnabled());
    }

    public function test_disable_auto_discovery(): void
    {
        $this->registry->disableAutoDiscovery();
        $this->assertFalse($this->registry->isAutoDiscoveryEnabled());
    }

    public function test_enable_auto_discovery(): void
    {
        $this->registry->disableAutoDiscovery();
        $this->registry->enableAutoDiscovery();
        $this->assertTrue($this->registry->isAutoDiscoveryEnabled());
    }

    public function test_count_returns_correct_number(): void
    {
        $this->assertEquals(0, $this->registry->count());

        $this->registry->register(Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1']));
        $this->assertEquals(1, $this->registry->count());

        $this->registry->register(Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2']));
        $this->assertEquals(2, $this->registry->count());

        $this->registry->unregister('tool1');
        $this->assertEquals(1, $this->registry->count());
    }
}
