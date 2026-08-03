# 📦 Laravel Admin Tools Library

Pacote reutilizável para Laravel que fornece um painel administrativo com ferramentas (Telescope, Log Viewer, Documentação API) que se auto-registram quando instaladas.

## ✨ Características

- 🔍 **Auto-Discovery**: Ferramentas se registram automaticamente quando instaladas
- 📦 **Reutilizável**: Use em qualquer projeto Laravel 13+
- 🔐 **Seguro**: Protegido por middleware (APP_DEBUG + Auth + Admin-only)
- 🧩 **Extensível**: Crie novos providers facilmente
- 🎯 **Zero Acoplamento**: Não requer banco de dados nem modificações de core

## 🚀 Uso Rápido

### Instalação

```bash
# Em seu projeto Laravel
composer require grupo3rn/admin-tools-library

# Publicar configuração (opcional)
php artisan vendor:publish --provider="Grupo3RN\AdminToolsLibrary\Providers\AdminToolsServiceProvider"
```

### Criar Tool Provider

```php
<?php
namespace App\Providers;

use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

class AdminToolsBootstrapProvider implements ToolProvider
{
    public function tools(): array
    {
        return [
            Tool::make([
                'id' => 'telescope',
                'name' => 'Telescope',
                'description' => '🔭 Monitore requests & queries',
                'icon' => '🔭',
                'url' => '/telescope',
                'enabled' => true,
                'package' => 'laravel/telescope',
            ]),
        ];
    }

    public function registerTools(ToolRegistry $registry): void
    {
        foreach ($this->tools() as $tool) {
            $registry->register($tool);
        }
    }
}
```

### Registrar Provider

```php
// config/admin-tools.php
return [
    'tools' => [
        App\Providers\AdminToolsBootstrapProvider::class,
    ],
];
```

### Acessar Painel

```
http://seu-projeto.local/tools
```

## 📋 Documentação

- [**Plano de Implementação**](docs/PLANO.md) - 10 fases, arquitetura, decisões
- [**Guia de Instalação**](docs/INSTALACAO.md) - Motor de Crédito, outro projeto, troubleshooting
- [**Arquitetura**](docs/ARQUITETURA.md) - Registry, Discovery, ToolProvider
- [**Desenvolvimento**](docs/DESENVOLVIMENTO.md) - Setup local, contribuindo
- [**API Reference**](docs/API.md) - Classes, interfaces, métodos

## 🛠️ Tech Stack

- **PHP**: 8.5+
- **Laravel**: 13.0+
- **Database**: Não requerido
- **Dependências**: Illuminate/Support, Illuminate/Http, Illuminate/Routing, Illuminate/View

## 📦 Estrutura do Projeto

```
laravel-admin-tools/
├── src/
│   ├── Registry/
│   │   ├── Tool.php
│   │   ├── ToolRegistry.php
│   │   └── ToolCollection.php
│   ├── Contracts/
│   │   ├── ToolProvider.php
│   │   └── Discoverable.php
│   ├── Discovery/
│   │   ├── PackageDiscoverer.php
│   │   ├── ConfigDiscoverer.php
│   │   └── ManifestDiscoverer.php
│   ├── Providers/
│   │   └── AdminToolsServiceProvider.php
│   ├── Http/
│   │   └── Controllers/
│   │       ├── ToolsViewController.php
│   │       └── ToolsListController.php
│   ├── Console/
│   │   └── Commands/
│   │       ├── DiscoverToolsCommand.php
│   │       └── ListToolsCommand.php
│   └── Exceptions/
│       ├── ToolNotFoundException.php
│       └── InvalidToolException.php
├── config/
│   └── admin-tools.php
├── resources/
│   └── views/
│       ├── tools/
│       │   └── index.blade.php
│       └── partials/
│           └── toolbar.blade.php
├── routes/
│   └── web.php
├── tests/
│   ├── Unit/
│   │   ├── Registry/
│   │   └── Discovery/
│   └── Feature/
│       ├── ToolsViewTest.php
│       └── AutoDiscoveryTest.php
├── docs/
│   ├── PLANO.md
│   ├── INSTALACAO.md
│   ├── ARQUITETURA.md
│   ├── DESENVOLVIMENTO.md
│   └── API.md
├── composer.json
├── phpunit.xml
└── README.md
```

## 🎯 Recursos Principais

### ToolRegistry
Container central que armazena e gerencia ferramentas:

```php
$registry = app(ToolRegistry::class);
$registry->register($tool);
$registry->all();                    // Todas as ferramentas
$registry->all()->enabled();         // Apenas habilitadas
$registry->all()->byPackage('tele'); // Por package
```

### ToolProvider
Interface que packages implementam:

```php
interface ToolProvider {
    public function tools(): array;
    public function registerTools(ToolRegistry $registry): void;
}
```

### Discovery
Auto-descobre ferramentas de:
- Configuração (`config/admin-tools.php`)
- Packages instalados (via ToolProvider)
- Manifest cache (produção)

## 🔐 Segurança

- ✅ Middleware `tools.debug-only`: Bloqueia se APP_DEBUG=false
- ✅ Middleware `auth`: Requer autenticação
- ✅ Middleware `only-admin`: Requer privilégio admin
- ✅ Zero banco de dados
- ✅ Zero injeção de SQL
- ✅ Views escapadas

## 📊 Status

**Fase**: Planejamento ✓  
**Implementação**: Pronta para começar  
**Release**: v1.0 planejado para 3 semanas

## 🤝 Contribuindo

Veja [DESENVOLVIMENTO.md](docs/DESENVOLVIMENTO.md) para instruções de setup local e contribuição.

## 📝 Licença

Proprietary - Grupo 3RN

## 📞 Contato

- **Responsável**: Allyson Pereira da Mata
- **Email**: allyson.pereira@grupo3rn.com.br
- **Slack**: #motor-credito
