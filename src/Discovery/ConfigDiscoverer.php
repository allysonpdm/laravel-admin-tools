<?php

namespace Grupo3RN\AdminToolsLibrary\Discovery;

use Illuminate\Contracts\Foundation\Application;
use Grupo3RN\AdminToolsLibrary\Registry\ToolCollection;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;
use Throwable;
use Illuminate\Support\Facades\Log;

/**
 * Descobre ferramentas definidas em config/admin-tools.php.
 *
 * @package Grupo3RN\AdminToolsLibrary\Discovery
 */
class ConfigDiscoverer
{
    /**
     * Cria nova instância do discoverer.
     *
     * @param Application $app
     */
    public function __construct(
        private readonly Application $app,
    ) {}

    /**
     * Descobre ferramentas de config.
     *
     * @return ToolCollection
     */
    public function discover(): ToolCollection
    {
        $tools = new ToolCollection([]);

        try {
            $providers = config('admin-tools.tools', []);

            if (empty($providers)) {
                return $tools;
            }

            foreach ($providers as $providerClass) {
                $this->registerProviderTools($providerClass, $tools);
            }
        } catch (Throwable $e) {
            Log::warning('ConfigDiscoverer failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }

        return $tools;
    }

    /**
     * Registra as ferramentas de um provider.
     *
     * @param string $providerClass
     * @param ToolCollection $tools
     * @return void
     */
    private function registerProviderTools(string $providerClass, ToolCollection $tools): void
    {
        try {
            if (!class_exists($providerClass)) {
                Log::warning("Provider class not found: {$providerClass}");
                return;
            }

            $provider = $this->app->make($providerClass);

            if (!$provider instanceof ToolProvider) {
                Log::warning("Provider does not implement ToolProvider: {$providerClass}");
                return;
            }

            $providerTools = $provider->tools();

            foreach ($providerTools as $tool) {
                $tools->push($tool);
            }
        } catch (Throwable $e) {
            Log::warning('Failed to register tools from provider', [
                'provider' => $providerClass,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
