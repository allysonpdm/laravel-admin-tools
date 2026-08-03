<?php

namespace Grupo3RN\AdminToolsLibrary\Contracts;

use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

/**
 * Interface que packages implementam para registrar ferramentas.
 *
 * @package Grupo3RN\AdminToolsLibrary\Contracts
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
