<?php

namespace Grupo3RN\AdminToolsLibrary\Tests\Unit\Registry;

use PHPUnit\Framework\TestCase;
use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Registry\ToolCollection;

class ToolCollectionTest extends TestCase
{
    public function test_create_collection_with_tools(): void
    {
        $tools = [
            Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1']),
            Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2']),
        ];

        $collection = new ToolCollection($tools);

        $this->assertCount(2, $collection);
    }

    public function test_enabled_filter(): void
    {
        $tools = [
            Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1', 'enabled' => true]),
            Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2', 'enabled' => false]),
            Tool::make(['id' => 'tool3', 'name' => 'Tool 3', 'icon' => '3️⃣', 'url' => '/tool3', 'enabled' => true]),
        ];

        $collection = new ToolCollection($tools);
        $enabled = $collection->enabled();

        $this->assertCount(2, $enabled);
        $this->assertTrue($enabled->findById('tool1')->isEnabled());
        $this->assertTrue($enabled->findById('tool3')->isEnabled());
    }

    public function test_by_package_filter(): void
    {
        $tools = [
            Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1', 'package' => 'vendor/pkg1']),
            Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2', 'package' => 'vendor/pkg2']),
            Tool::make(['id' => 'tool3', 'name' => 'Tool 3', 'icon' => '3️⃣', 'url' => '/tool3', 'package' => 'vendor/pkg1']),
        ];

        $collection = new ToolCollection($tools);
        $filtered = $collection->byPackage('vendor/pkg1');

        $this->assertCount(2, $filtered);
        $this->assertEquals('vendor/pkg1', $filtered->findById('tool1')->getPackage());
        $this->assertEquals('vendor/pkg1', $filtered->findById('tool3')->getPackage());
    }

    public function test_find_by_id(): void
    {
        $tool1 = Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1']);
        $tool2 = Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2']);

        $collection = new ToolCollection([$tool1, $tool2]);

        $found = $collection->findById('tool1');
        $this->assertEquals($tool1->id, $found->id);
        $this->assertEquals($tool1->name, $found->name);

        $notFound = $collection->findById('nonexistent');
        $this->assertNull($notFound);
    }

    public function test_filter_by_condition(): void
    {
        $tools = [
            Tool::make(['id' => 'tool1', 'name' => 'Telescope', 'icon' => '🔭', 'url' => '/telescope']),
            Tool::make(['id' => 'tool2', 'name' => 'Logs', 'icon' => '📋', 'url' => '/logs']),
            Tool::make(['id' => 'tool3', 'name' => 'API', 'icon' => '📚', 'url' => '/api']),
        ];

        $collection = new ToolCollection($tools);
        $filtered = $collection->filterByCondition(fn($tool) => str_contains($tool->url, '/'));

        $this->assertCount(3, $filtered);

        $filtered2 = $collection->filterByCondition(fn($tool) => str_starts_with($tool->name, 'T'));
        $this->assertCount(1, $filtered2);
    }

    public function test_sort_by_ascending(): void
    {
        $tools = [
            Tool::make(['id' => 'c', 'name' => 'Charlie', 'icon' => 'C', 'url' => '/c']),
            Tool::make(['id' => 'a', 'name' => 'Alpha', 'icon' => 'A', 'url' => '/a']),
            Tool::make(['id' => 'b', 'name' => 'Bravo', 'icon' => 'B', 'url' => '/b']),
        ];

        $collection = new ToolCollection($tools);
        $sorted = $collection->sortBy('name');

        $names = $sorted->pluck('name')->values()->toArray();
        $this->assertEquals(['Alpha', 'Bravo', 'Charlie'], $names);
    }

    public function test_sort_by_name(): void
    {
        $tools = [
            Tool::make(['id' => 'a', 'name' => 'Zulu', 'icon' => 'Z', 'url' => '/z']),
            Tool::make(['id' => 'c', 'name' => 'Charlie', 'icon' => 'C', 'url' => '/c']),
            Tool::make(['id' => 'b', 'name' => 'Bravo', 'icon' => 'B', 'url' => '/b']),
        ];

        $collection = new ToolCollection($tools);
        $sorted = $collection->sortByName();

        $names = $sorted->pluck('name')->values()->toArray();
        $this->assertEquals(['Bravo', 'Charlie', 'Zulu'], $names);
    }

    public function test_chain_filters(): void
    {
        $tools = [
            Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1', 'enabled' => true, 'package' => 'vendor/pkg1']),
            Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2', 'enabled' => false, 'package' => 'vendor/pkg1']),
            Tool::make(['id' => 'tool3', 'name' => 'Tool 3', 'icon' => '3️⃣', 'url' => '/tool3', 'enabled' => true, 'package' => 'vendor/pkg2']),
        ];

        $collection = new ToolCollection($tools);
        $filtered = $collection
            ->enabled()
            ->byPackage('vendor/pkg1');

        $this->assertCount(1, $filtered);
        $this->assertEquals('tool1', $filtered->first()->id);
    }

    public function test_collection_inheritance(): void
    {
        $tools = [
            Tool::make(['id' => 'tool1', 'name' => 'Tool 1', 'icon' => '1️⃣', 'url' => '/tool1']),
            Tool::make(['id' => 'tool2', 'name' => 'Tool 2', 'icon' => '2️⃣', 'url' => '/tool2']),
        ];

        $collection = new ToolCollection($tools);

        // Test standard Collection methods
        $this->assertCount(2, $collection);
        $this->assertNotNull($collection->first());
        $this->assertNotNull($collection->last());

        $names = $collection->pluck('name');
        $this->assertCount(2, $names);
    }

    public function test_empty_collection_filters(): void
    {
        $collection = new ToolCollection([]);

        $this->assertCount(0, $collection->enabled());
        $this->assertCount(0, $collection->byPackage('vendor/pkg'));
        $this->assertNull($collection->findById('test'));
    }
}
