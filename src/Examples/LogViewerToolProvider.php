<?php

namespace AdminToolsLibrary\Examples;

use AdminToolsLibrary\Contracts\ToolProvider;
use AdminToolsLibrary\Registry\Tool;
use AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Exemplo de ToolProvider para Log Viewer.
 *
 * @package AdminToolsLibrary\Examples
 */
class LogViewerToolProvider implements ToolProvider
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
                'id' => 'logs',
                'name' => 'Logs',
                'description' => 'View and analyze application logs',
                'icon' => '📋',
                'url' => '/log-viewer',
                'enabled' => class_exists('\Opcodes\LogViewer\LogViewerServiceProvider'),
                'package' => 'opcodesio/log-viewer',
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
