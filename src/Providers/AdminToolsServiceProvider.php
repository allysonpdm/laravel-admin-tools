<?php

namespace Grupo3RN\AdminToolsLibrary\Providers;

use Illuminate\Support\ServiceProvider;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;
use Grupo3RN\AdminToolsLibrary\Discovery\ConfigDiscoverer;
use Grupo3RN\AdminToolsLibrary\Discovery\PackageDiscoverer;
use Grupo3RN\AdminToolsLibrary\Discovery\ManifestDiscoverer;
use Grupo3RN\AdminToolsLibrary\Console\Commands\DiscoverToolsCommand;
use Grupo3RN\AdminToolsLibrary\Console\Commands\ListToolsCommand;
use Throwable;
use Illuminate\Support\Facades\Log;

/**
 * Service provider que registra e auto-descobre ferramentas administrativas.
 *
 * @package Grupo3RN\AdminToolsLibrary\Providers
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
        $this->loadRoutes();
        $this->loadViews();
        $this->discoverAndRegisterTools();
        $this->registerCommands();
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
