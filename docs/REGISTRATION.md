# Registrando Ferramentas Administrativas

A biblioteca Admin Tools fornece dois mecanismos para registrar ferramentas:

## 1. Auto-Discovery (Recomendado)

Se um package implementa `ToolProvider`, será descoberto automaticamente.

### Exemplo: Registrar Telescope

```php
// seu-package/src/TelescopeToolProvider.php
namespace SeuPackage;

use AdminToolsLibrary\Contracts\ToolProvider;
use AdminToolsLibrary\Registry\Tool;
use AdminToolsLibrary\Registry\ToolRegistry;

class TelescopeToolProvider implements ToolProvider
{
    public function tools(): array
    {
        return [
            Tool::make([
                'id' => 'telescope',
                'name' => 'Telescope',
                'description' => 'Monitor requests, queries, events',
                'icon' => '🔭',
                'url' => '/telescope',
                'enabled' => class_exists('\Laravel\Telescope\Telescope'),
                'package' => 'laravel/telescope',
            ]),
        ];
    }

    public function registerTools(ToolRegistry $registry): void
    {
        foreach ($this->tools() as $tool) {
            if ($tool->isEnabled()) {
                $registry->register($tool);
            }
        }
    }
}
```

## 2. Registro via Config

```php
// config/admin-tools.php
'tools' => [
    \SeuPackage\TelescopeToolProvider::class,
    \SeuPackage\LogViewerToolProvider::class,
]
```

## 3. Instalação de Packages Recomendados

Para adicionar Telescope e Log-viewer:

```bash
# Telescope
composer require laravel/telescope

# Log-viewer (Spatie)
composer require spatie/laravel-log-viewer
```

Depois registre manualmente no `config/admin-tools.php` se não forem descobertos automaticamente.

## Como Funciona a Discovery

1. **ConfigDiscoverer**: Lê `config/admin-tools.php`
2. **PackageDiscoverer**: Busca classes que implementam `ToolProvider` nos packages instalados
3. Cada ToolProvider registra suas ferramentas
4. Apenas ferramentas com `enabled: true` aparecem no painel

## Checklist para Nova Ferramenta

- [ ] Package instalado via composer
- [ ] Implementa `ToolProvider` (ou registrado em config)
- [ ] `enabled` retorna `true` (geralmente verifica se classe existe)
- [ ] Campo `url` aponta para rota correta
- [ ] Campo `icon` definido
- [ ] Middleware de auth configurado corretamente
