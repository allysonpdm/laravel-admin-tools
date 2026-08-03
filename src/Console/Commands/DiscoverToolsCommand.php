<?php

namespace Grupo3RN\AdminToolsLibrary\Console\Commands;

use Illuminate\Console\Command;
use Grupo3RN\AdminToolsLibrary\Discovery\ManifestDiscoverer;
use Grupo3RN\AdminToolsLibrary\Discovery\ConfigDiscoverer;
use Grupo3RN\AdminToolsLibrary\Discovery\PackageDiscoverer;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Comando Artisan para descobrir e listar ferramentas.
 */
class DiscoverToolsCommand extends Command
{
    /**
     * Assinatura do comando.
     *
     * @var string
     */
    protected $signature = 'admin-tools:discover {--rebuild} {--clear}';

    /**
     * Descrição do comando.
     *
     * @var string
     */
    protected $description = 'Discover and list registered admin tools';

    /**
     * Executa o comando.
     *
     * @return int
     */
    public function handle(): int
    {
        if ($this->option('clear')) {
            $registry = app(ToolRegistry::class);
            $registry->clear();
            $this->info('Cleared all tools.');
        }

        if ($this->option('rebuild')) {
            $manifest = app(ManifestDiscoverer::class);
            $manifest->rebuildManifest();
            $this->info('Manifest rebuilt.');
        }

        $this->info('Discovering admin tools...');
        $this->newLine();

        // Descobrir de config
        $configDiscoverer = app(ConfigDiscoverer::class);
        $configTools = $configDiscoverer->discover();

        // Descobrir de packages
        $packageDiscoverer = app(PackageDiscoverer::class);
        $providers = $packageDiscoverer->discover();

        // Registrar
        $registry = app(ToolRegistry::class);
        $total = 0;

        foreach ($configTools as $tool) {
            try {
                $registry->register($tool);
                $total++;
            } catch (\Throwable $e) {
                $this->warn("Failed to register tool: {$e->getMessage()}");
            }
        }

        foreach ($providers as $provider) {
            try {
                $provider->registerTools($registry);
            } catch (\Throwable $e) {
                $this->warn("Failed to register provider: {$e->getMessage()}");
            }
        }

        // Exibir tabela
        $tools = $registry->all();

        if ($tools->count() === 0) {
            $this->warn('No tools found.');
            return 0;
        }

        $headers = ['ID', 'Name', 'Package', 'Enabled'];
        $rows = [];

        foreach ($tools as $tool) {
            $rows[] = [
                $tool->id,
                $tool->name,
                $tool->package ?? '-',
                $tool->enabled ? 'Yes' : 'No',
            ];
        }

        $this->table($headers, $rows);
        $this->info("Found {$tools->count()} tools");

        return 0;
    }
}
