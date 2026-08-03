<?php

namespace Grupo3RN\AdminToolsLibrary\Registry;

use Grupo3RN\AdminToolsLibrary\Exceptions\InvalidToolException;

/**
 * Value object imutável que representa uma ferramenta administrativa.
 *
 * @package Grupo3RN\AdminToolsLibrary\Registry
 */
final class Tool
{
    /**
     * Cria uma nova ferramenta.
     *
     * @param string $id
     * @param string $name
     * @param string $description
     * @param string $icon
     * @param string $url
     * @param bool $enabled
     * @param string|null $package
     * @param array $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $description,
        public readonly string $icon,
        public readonly string $url,
        public readonly bool $enabled = true,
        public readonly ?string $package = null,
        public readonly array $metadata = [],
    ) {}

    /**
     * Cria uma ferramenta a partir de um array.
     *
     * @param array $data
     * @return self
     * @throws InvalidToolException
     */
    public static function make(array $data): self
    {
        self::validateData($data);

        return new self(
            id: $data['id'],
            name: $data['name'],
            description: $data['description'] ?? '',
            icon: $data['icon'] ?? '🛠️',
            url: $data['url'],
            enabled: $data['enabled'] ?? true,
            package: $data['package'] ?? null,
            metadata: $data['metadata'] ?? [],
        );
    }

    /**
     * Valida os dados da ferramenta.
     *
     * @param array $data
     * @return void
     * @throws InvalidToolException
     */
    private static function validateData(array $data): void
    {
        if (empty($data['id']) || !is_string($data['id'])) {
            throw new InvalidToolException('Tool ID is required and must be a string');
        }

        if (!preg_match('/^[a-z0-9_-]+$/i', $data['id'])) {
            throw new InvalidToolException('Tool ID must contain only alphanumeric characters, hyphens, and underscores');
        }

        if (strlen($data['id']) > 100) {
            throw new InvalidToolException('Tool ID must not exceed 100 characters');
        }

        if (empty($data['name']) || !is_string($data['name'])) {
            throw new InvalidToolException('Tool name is required and must be a string');
        }

        if (strlen($data['name']) > 200) {
            throw new InvalidToolException('Tool name must not exceed 200 characters');
        }

        if (empty($data['url']) || !is_string($data['url'])) {
            throw new InvalidToolException('Tool URL is required and must be a string');
        }

        // Validar URLs absolutas ou relativas
        $isAbsolute = filter_var($data['url'], FILTER_VALIDATE_URL);
        $isRelative = preg_match('/^\/[a-zA-Z0-9\/_\-\.]*$/', $data['url']);

        if (!$isAbsolute && !$isRelative) {
            throw new InvalidToolException('Tool URL must be a valid URL');
        }

        if (preg_match('/^(javascript|data|vbscript):/i', $data['url'])) {
            throw new InvalidToolException('Tool URL contains unsafe protocol');
        }

        if (strlen($data['url']) > 500) {
            throw new InvalidToolException('Tool URL must not exceed 500 characters');
        }
    }

    /**
     * Verifica se a ferramenta está habilitada.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * Obtém o package que fornece esta ferramenta.
     *
     * @return string|null
     */
    public function getPackage(): ?string
    {
        return $this->package;
    }

    /**
     * Serializa a ferramenta para um array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'icon' => $this->icon,
            'url' => $this->url,
            'enabled' => $this->enabled,
            'package' => $this->package,
            'metadata' => $this->metadata,
        ];
    }
}
