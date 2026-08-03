<?php

namespace Grupo3RN\AdminToolsLibrary\Discovery;

use Illuminate\Contracts\Foundation\Application;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;
use ReflectionClass;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;
use Illuminate\Support\Facades\Log;

/**
 * Descobre ferramentas de packages instalados que implementam ToolProvider.
 *
 * @package Grupo3RN\AdminToolsLibrary\Discovery
 */
class PackageDiscoverer
{
    /**
     * Cache de providers descobertos.
     *
     * @var array<string, ToolProvider>
     */
    private array $providers = [];

    /**
     * Cria nova instância do discoverer.
     *
     * @param Application $app
     */
    public function __construct(
        private readonly Application $app,
    ) {}

    /**
     * Descobre providers em packages instalados.
     *
     * @return array<ToolProvider>
     */
    public function discover(): array
    {
        if (!empty($this->providers)) {
            return array_values($this->providers);
        }

        try {
            $this->findProvidersInVendor();
        } catch (Throwable $e) {
            Log::warning('PackageDiscoverer failed', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }

        return array_values($this->providers);
    }

    /**
     * Procura por ToolProviders em vendor/
     *
     * @return void
     */
    private function findProvidersInVendor(): void
    {
        $vendorPath = base_path('vendor');

        if (!is_dir($vendorPath)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $vendorPath,
                FilesystemIterator::SKIP_DOTS | FilesystemIterator::FOLLOW_SYMLINKS
            ),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        $processed = [];

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = $file->getPathname();

            // Evitar processar o mesmo arquivo várias vezes
            if (isset($processed[$path])) {
                continue;
            }
            $processed[$path] = true;

            // Limitar busca a diretórios conhecidos para performance
            if (!$this->shouldProcessFile($path)) {
                continue;
            }

            $this->checkFileForProvider($path);
        }
    }

    /**
     * Verifica se arquivo deve ser processado.
     *
     * @param string $path
     * @return bool
     */
    private function shouldProcessFile(string $path): bool
    {
        // Pular arquivos de test/spec
        if (preg_match('/\/(tests?|spec)\//i', $path)) {
            return false;
        }

        // Pular arquivos vendor internos (vendor/vendor/...)
        if (substr_count($path, '/vendor/') > 1) {
            return false;
        }

        return true;
    }

    /**
     * Verifica se arquivo contém um ToolProvider.
     *
     * @param string $path
     * @return void
     */
    private function checkFileForProvider(string $path): void
    {
        try {
            $contents = file_get_contents($path);

            if (!str_contains($contents, 'ToolProvider')) {
                return;
            }

            $classes = $this->extractClassesFromFile($path, $contents);

            foreach ($classes as $class) {
                if ($this->isToolProvider($class)) {
                    $this->registerProvider($class);
                }
            }
        } catch (Throwable $e) {
            // Silentmente ignorar erros em descoberta
        }
    }

    /**
     * Extrai nomes de classes de um arquivo.
     *
     * @param string $path
     * @param string $contents
     * @return array<string>
     */
    private function extractClassesFromFile(string $path, string $contents): array
    {
        $classes = [];

        // Extrair namespace
        $namespace = '';
        if (preg_match('/namespace\s+([\w\\\\]+);/', $contents, $matches)) {
            $namespace = $matches[1];
        }

        // Extrair nomes de classes (class, final class, abstract class)
        if (preg_match_all('/^\s*(final\s+|abstract\s+)?class\s+(\w+)/m', $contents, $matches)) {
            foreach ($matches[2] as $className) {
                if ($namespace) {
                    $classes[] = $namespace . '\\' . $className;
                } else {
                    $classes[] = $className;
                }
            }
        }

        return $classes;
    }

    /**
     * Verifica se classe implementa ToolProvider.
     *
     * @param string $class
     * @return bool
     */
    private function isToolProvider(string $class): bool
    {
        try {
            if (!class_exists($class)) {
                return false;
            }

            $reflection = new ReflectionClass($class);

            return $reflection->implementsInterface(ToolProvider::class);
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Registra um provider descoberto.
     *
     * @param string $class
     * @return void
     */
    private function registerProvider(string $class): void
    {
        try {
            $provider = $this->app->make($class);

            if ($provider instanceof ToolProvider) {
                $this->providers[$class] = $provider;
            }
        } catch (Throwable $e) {
            Log::debug("Failed to instantiate provider: {$class}", [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
