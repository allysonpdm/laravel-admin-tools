<?php

namespace Grupo3RN\AdminToolsLibrary\Contracts;

/**
 * Interface opcional para packages que podem descobrir-se automaticamente.
 *
 * @package Grupo3RN\AdminToolsLibrary\Contracts
 */
interface Discoverable
{
    /**
     * Verifica se ferramenta está disponível.
     *
     * @return bool
     */
    public function isAvailable(): bool;
}
