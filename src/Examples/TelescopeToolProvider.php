<?php

namespace AdminToolsLibrary\Examples;

use AdminToolsLibrary\Contracts\ToolProvider;
use AdminToolsLibrary\Registry\Tool;
use AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Exemplo de ToolProvider para Telescope.
 *
 * @package AdminToolsLibrary\Examples
 */
class TelescopeToolProvider implements ToolProvider
{
    /**
     * Retorna array de ferramentas.
     *
     * @return array<Tool>
     */
    public function tools(): array
    {
        return [
            Tool::make([
                'id' => 'telescope',
                'name' => 'Telescope',
                'description' => 'Monitor requests, queries, and events in real-time',
                'icon' => '🔭',
                'url' => '/telescope',
                'enabled' => class_exists('\Laravel\Telescope\Telescope'),
                'package' => 'laravel/telescope',
            ]),
        ];
    }

    /**
     * Registra ferramentas no registry.
     *
     * @param ToolRegistry $registry
     * @return void
     */
    public function registerTools(ToolRegistry $registry): void
    {
        foreach ($this->tools() as $tool) {
            if ($tool->isEnabled()) {
                $registry->register($tool);
            }
        }
    }
}
