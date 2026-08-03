<?php

namespace Grupo3RN\AdminToolsLibrary\Tests\Unit\Discovery;

use PHPUnit\Framework\TestCase;
use Illuminate\Container\Container;
use Grupo3RN\AdminToolsLibrary\Discovery\ConfigDiscoverer;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;
use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

class TestToolProvider implements ToolProvider
{
    public function tools(): array
    {
        return [
            Tool::make([
                'id' => 'test-tool',
                'name' => 'Test Tool',
                'icon' => '🧪',
                'url' => '/test',
            ]),
        ];
    }

    public function registerTools(ToolRegistry $registry): void
    {
        foreach ($this->tools() as $tool) {
            $registry->register($tool);
        }
    }
}

class ConfigDiscovererTest extends TestCase
{
    private ConfigDiscoverer $discoverer;
    private Container $app;

    protected function setUp(): void
    {
        $this->app = new Container();
        $this->discoverer = new ConfigDiscoverer($this->app);

        // Mock config
        $this->app->singleton('config', function () {
            return new class {
                public function get($key, $default = null)
                {
                    if ($key === 'admin-tools.tools') {
                        return $GLOBALS['admin_tools_providers'] ?? [];
                    }
                    return $default;
                }
            };
        });
    }

    public function test_discover_with_empty_config(): void
    {
        $GLOBALS['admin_tools_providers'] = [];

        $collection = $this->discoverer->discover();

        $this->assertCount(0, $collection);
    }

    public function test_discover_with_valid_provider(): void
    {
        $GLOBALS['admin_tools_providers'] = [TestToolProvider::class];

        $this->app->singleton(TestToolProvider::class, fn() => new TestToolProvider());

        $collection = $this->discoverer->discover();

        $this->assertCount(1, $collection);
        $this->assertNotNull($collection->findById('test-tool'));
    }

    public function test_discover_gracefully_handles_invalid_provider(): void
    {
        $GLOBALS['admin_tools_providers'] = ['NonExistentProvider'];

        $collection = $this->discoverer->discover();

        $this->assertCount(0, $collection);
    }
}
