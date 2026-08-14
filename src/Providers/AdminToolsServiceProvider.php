<?php

namespace AdminToolsLibrary\Providers;

use Illuminate\Support\ServiceProvider;
use AdminToolsLibrary\Registry\ToolRegistry;
use AdminToolsLibrary\Discovery\ConfigDiscoverer;
use AdminToolsLibrary\Discovery\PackageDiscoverer;
use AdminToolsLibrary\Discovery\ManifestDiscoverer;
use AdminToolsLibrary\Console\Commands\DiscoverToolsCommand;
use AdminToolsLibrary\Console\Commands\ListToolsCommand;
use Throwable;
use Illuminate\Support\Facades\Log;

/**
 * Service provider que registra e auto-descobre ferramentas administrativas.
 *
 * @package AdminToolsLibrary\Providers
 */
class AdminToolsServiceProvider extends ServiceProvider
{
    /**
     * Registra os bindings no container.
     *
     * @return void
     */
    public function register(): void
    {
        $this->registerSingletons();
    }

    /**
     * Executa lógica no boot da aplicação.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->registerMiddleware();
        $this->loadRoutes();
        $this->loadViews();
        $this->publishAssets();
        $this->discoverAndRegisterTools();
        $this->registerCommands();
    }

    /**
     * Registra middleware aliases.
     *
     * @return void
     */
    private function registerMiddleware(): void
    {
        $this->app['router']->aliasMiddleware('tools.debug-only', \AdminToolsLibrary\Http\Middleware\DebugOnlyMiddleware::class);
        $this->app['router']->aliasMiddleware('only-admin', \AdminToolsLibrary\Http\Middleware\OnlyAdminMiddleware::class);
    }

    /**
     * Registra singletons no container.
     *
     * @return void
     */
    private function registerSingletons(): void
    {
        $this->app->singleton(ToolRegistry::class, function () {
            return new ToolRegistry();
        });

        $this->app->singleton(ConfigDiscoverer::class, function ($app) {
            return new ConfigDiscoverer($app);
        });

        $this->app->singleton(PackageDiscoverer::class, function ($app) {
            return new PackageDiscoverer($app);
        });

        $this->app->singleton(ManifestDiscoverer::class, function ($app) {
            return new ManifestDiscoverer($app);
        });
    }

    /**
     * Carrega rotas do package.
     *
     * @return void
     */
    private function loadRoutes(): void
    {
        $routesPath = __DIR__ . '/../../routes/web.php';

        if (file_exists($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }
    }

    /**
     * Carrega views do package.
     *
     * @return void
     */
    private function loadViews(): void
    {
        $viewsPath = __DIR__ . '/../../resources/views';

        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, 'admin-tools');
        }
    }

    /**
     * Publica assets do package.
     *
     * @return void
     */
    private function publishAssets(): void
    {
        $configPath = __DIR__ . '/../../config/admin-tools.php';
        if (file_exists($configPath)) {
            $this->publishes([
                $configPath => config_path('admin-tools.php'),
            ], 'admin-tools-config');
        }

        $viewsPath = __DIR__ . '/../../resources/views';
        if (is_dir($viewsPath)) {
            $this->publishes([
                $viewsPath => resource_path('views/vendor/admin-tools'),
            ], 'admin-tools-views');
        }
    }

    /**
     * Executa discovery e registra ferramentas.
     *
     * @return void
     */
    private function discoverAndRegisterTools(): void
    {
        try {
            $registry = $this->app->make(ToolRegistry::class);

            // Config discovery
            if (config('admin-tools.auto_discovery.enabled', true)) {
                $this->discoverFromConfig($registry);
            }

            // Package discovery
            if (config('admin-tools.auto_discovery.packages', true)) {
                $this->discoverFromPackages($registry);
            }
        } catch (Throwable $e) {
            Log::warning('Failed to execute admin tools discovery', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }
    }

    /**
     * Descobre ferramentas de config.
     *
     * @param ToolRegistry $registry
     * @return void
     */
    private function discoverFromConfig(ToolRegistry $registry): void
    {
        try {
            $discoverer = $this->app->make(ConfigDiscoverer::class);
            $tools = $discoverer->discover();

            foreach ($tools as $tool) {
                try {
                    $registry->register($tool);
                } catch (Throwable $e) {
                    Log::warning('Failed to register tool from config', [
                        'tool_id' => $tool?->id ?? 'unknown',
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } catch (Throwable $e) {
            Log::warning('Config discovery failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Descobre ferramentas de packages.
     *
     * @param ToolRegistry $registry
     * @return void
     */
    private function discoverFromPackages(ToolRegistry $registry): void
    {
        try {
            $discoverer = $this->app->make(PackageDiscoverer::class);
            $providers = $discoverer->discover();

            foreach ($providers as $provider) {
                try {
                    $provider->registerTools($registry);
                } catch (Throwable $e) {
                    Log::warning('Failed to register tools from provider', [
                        'provider' => get_class($provider),
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } catch (Throwable $e) {
            Log::warning('Package discovery failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Registra comandos Artisan.
     *
     * @return void
     */
    private function registerCommands(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            DiscoverToolsCommand::class,
            ListToolsCommand::class,
        ]);
    }
}
