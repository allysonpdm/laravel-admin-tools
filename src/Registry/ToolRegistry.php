<?php

namespace Grupo3RN\AdminToolsLibrary\Registry;

/**
 * Container central para gerenciar ferramentas administrativas.
 *
 * @package Grupo3RN\AdminToolsLibrary\Registry
 */
final class ToolRegistry
{
    /**
     * Array com as ferramentas registradas.
     *
     * @var array<string, Tool>
     */
    private array $tools = [];

    /**
     * Controla se auto-discovery está ativo.
     *
     * @var bool
     */
    private bool $autoDiscoveryEnabled = true;

    /**
     * Registra uma ferramenta no registry.
     *
     * @param Tool $tool
     * @return void
     */
    public function register(Tool $tool): void
    {
        $this->tools[$tool->id] = $tool;
    }

    /**
     * Registra múltiplas ferramentas.
     *
     * @param array<Tool> $tools
     * @return void
     */
    public function registerMany(array $tools): void
    {
        foreach ($tools as $tool) {
            $this->register($tool);
        }
    }

    /**
     * Retorna todas as ferramentas registradas.
     *
     * @return ToolCollection
     */
    public function all(): ToolCollection
    {
        return new ToolCollection($this->tools);
    }

    /**
     * Obtém uma ferramenta específica por ID.
     *
     * @param string $id
     * @return Tool|null
     */
    public function get(string $id): ?Tool
    {
        return $this->tools[$id] ?? null;
    }

    /**
     * Verifica se uma ferramenta existe.
     *
     * @param string $id
     * @return bool
     */
    public function has(string $id): bool
    {
        return isset($this->tools[$id]);
    }

    /**
     * Desregistra uma ferramenta.
     *
     * @param string $id
     * @return void
     */
    public function unregister(string $id): void
    {
        unset($this->tools[$id]);
    }

    /**
     * Limpa todas as ferramentas.
     *
     * @return void
     */
    public function clear(): void
    {
        $this->tools = [];
    }

    /**
     * Verifica se auto-discovery está habilitado.
     *
     * @return bool
     */
    public function isAutoDiscoveryEnabled(): bool
    {
        return $this->autoDiscoveryEnabled;
    }

    /**
     * Desabilita auto-discovery.
     *
     * @return void
     */
    public function disableAutoDiscovery(): void
    {
        $this->autoDiscoveryEnabled = false;
    }

    /**
     * Reabilita auto-discovery.
     *
     * @return void
     */
    public function enableAutoDiscovery(): void
    {
        $this->autoDiscoveryEnabled = true;
    }

    /**
     * Retorna a contagem de ferramentas.
     *
     * @return int
     */
    public function count(): int
    {
        return count($this->tools);
    }
}
