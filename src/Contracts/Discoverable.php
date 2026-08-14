<?php

namespace AdminToolsLibrary\Contracts;

/**
 * Interface opcional para packages que podem descobrir-se automaticamente.
 *
 * @package AdminToolsLibrary\Contracts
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
