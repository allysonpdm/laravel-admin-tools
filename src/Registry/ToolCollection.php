<?php

namespace Grupo3RN\AdminToolsLibrary\Registry;

use Illuminate\Support\Collection;

/**
 * Collection especializada para gerenciar ferramentas.
 *
 * @package Grupo3RN\AdminToolsLibrary\Registry
 */
class ToolCollection extends Collection
{
    /**
     * Filtra apenas ferramentas habilitadas.
     *
     * @return self
     */
    public function enabled(): self
    {
        return $this->filter(fn(Tool $tool) => $tool->isEnabled());
    }

    /**
     * Filtra ferramentas por package.
     *
     * @param string $package
     * @return self
     */
    public function byPackage(string $package): self
    {
        return $this->filter(fn(Tool $tool) => $tool->getPackage() === $package);
    }

    /**
     * Encontra uma ferramenta por ID.
     *
     * @param string $id
     * @return Tool|null
     */
    public function findById(string $id): ?Tool
    {
        return $this->first(fn(Tool $tool) => $tool->id === $id);
    }

    /**
     * Filtra com uma condição customizada.
     *
     * @param callable $condition
     * @return self
     */
    public function filterByCondition(callable $condition): self
    {
        return $this->filter($condition);
    }

    /**
     * Ordena por um atributo em ordem crescente.
     *
     * @param string $key
     * @return self
     */
    public function sortByName(): self
    {
        return $this->sortBy('name');
    }
}
