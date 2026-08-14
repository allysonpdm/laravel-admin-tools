<?php

namespace AdminToolsLibrary\Contracts;

use AdminToolsLibrary\Registry\Tool;
use AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Interface que packages implementam para registrar ferramentas.
 *
 * @package AdminToolsLibrary\Contracts
 */
interface ToolProvider
{
    /**
     * Retorna array de ferramentas fornecidas.
     *
     * @return array<Tool>
     */
    public function tools(): array;

    /**
     * Registra ferramentas no registry.
     *
     * @param ToolRegistry $registry
     * @return void
     */
    public function registerTools(ToolRegistry $registry): void;
}
