<?php

namespace Grupo3RN\AdminToolsLibrary\Discovery;

use Illuminate\Contracts\Foundation\Application;
use Throwable;
use Illuminate\Support\Facades\Log;

/**
 * Descobre ferramentas via cache (produção).
 *
 * @package Grupo3RN\AdminToolsLibrary\Discovery
 */
class ManifestDiscoverer
{
    /**
     * Caminho do arquivo de manifest.
     *
     * @var string
     */
    private string $manifestPath;

    /**
     * Cria nova instância do discoverer.
     *
     * @param Application $app
     */
    public function __construct(
        private readonly Application $app,
    ) {
        $this->manifestPath = base_path('bootstrap/cache/admin-tools-manifest.json');
    }

    /**
     * Descobre usando manifest (cache).
     *
     * @return array
     */
    public function discover(): array
    {
        try {
            // Em desenvolvimento, sempre reconstrói
            if (config('app.debug')) {
                return $this->rebuildManifest();
            }

            // Em produção, usa cache se existe
            if ($this->manifestExists()) {
                return $this->loadManifest();
            }

            return $this->rebuildManifest();
        } catch (Throwable $e) {
            Log::warning('ManifestDiscoverer failed', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Reconstrói o arquivo de manifest.
     *
     * @return array
     */
    public function rebuildManifest(): array
    {
        try {
            $data = $this->buildManifestData();

            $this->saveManifest($data);

            return $data;
        } catch (Throwable $e) {
            Log::warning('Failed to rebuild manifest', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Constrói os dados do manifest.
     *
     * @return array
     */
    private function buildManifestData(): array
    {
        // Retorna array com providers descobertos
        // Formato: ['providers' => [...]]
        return [
            'providers' => [],
            'timestamp' => now()->timestamp,
        ];
    }

    /**
     * Verifica se arquivo de manifest existe.
     *
     * @return bool
     */
    private function manifestExists(): bool
    {
        return file_exists($this->manifestPath);
    }

    /**
     * Carrega manifest do cache.
     *
     * @return array
     */
    private function loadManifest(): array
    {
        try {
            $contents = file_get_contents($this->manifestPath);
            $data = json_decode($contents, true);

            return $data ?? [];
        } catch (Throwable $e) {
            Log::warning('Failed to load manifest', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Salva manifest no cache.
     *
     * @param array $data
     * @return void
     */
    private function saveManifest(array $data): void
    {
        $dir = dirname($this->manifestPath);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($this->manifestPath, $json);
    }

    /**
     * Retorna caminho do manifest.
     *
     * @return string
     */
    public function getManifestPath(): string
    {
        return $this->manifestPath;
    }
}
