<?php

namespace Grupo3RN\AdminToolsLibrary\Console\Commands;

use Illuminate\Console\Command;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Comando Artisan para listar ferramentas registradas.
 */
class ListToolsCommand extends Command
{
    /**
     * Assinatura do comando.
     *
     * @var string
     */
    protected $signature = 'admin-tools:list {--enabled}';

    /**
     * Descrição do comando.
     *
     * @var string
     */
    protected $description = 'List all registered admin tools';

    /**
     * Executa o comando.
     *
     * @return int
     */
    public function handle(): int
    {
        $registry = app(ToolRegistry::class);
        $tools = $registry->all();

        if ($this->option('enabled')) {
            $tools = $tools->enabled();
        }

        if ($tools->count() === 0) {
            $this->info('No tools registered.');
            return 0;
        }

        $headers = ['ID', 'Name', 'URL', 'Package', 'Status'];
        $rows = [];

        foreach ($tools as $tool) {
            $package = $tool->package ?? '-';
            if (strlen($package) > 20) {
                $package = substr($package, 0, 17) . '...';
            }

            $rows[] = [
                $tool->id,
                $tool->name,
                $tool->url,
                $package,
                $tool->enabled ? '✓' : '✗',
            ];
        }

        $this->table($headers, $rows);
        $this->info("Total: {$tools->count()} tools");

        return 0;
    }
}
