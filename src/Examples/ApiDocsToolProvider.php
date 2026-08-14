<?php

namespace AdminToolsLibrary\Examples;

use AdminToolsLibrary\Contracts\ToolProvider;
use AdminToolsLibrary\Registry\Tool;
use AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Exemplo de ToolProvider para API Documentation.
 *
 * @package AdminToolsLibrary\Examples
 */
class ApiDocsToolProvider implements ToolProvider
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
                'id' => 'api-docs',
                'name' => 'API Documentation',
                'description' => 'Explore and test your API endpoints',
                'icon' => '📚',
                'url' => '/docs/api',
                'enabled' => class_exists('\Dedoc\Scramble\Scramble'),
                'package' => 'dedoc/scramble',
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
