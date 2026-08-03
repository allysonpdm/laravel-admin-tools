# 📖 API Reference - Admin Tools Library

Documentação completa de classes, interfaces e métodos públicos.

---

## Registry

### Tool

**Namespace**: `Grupo3RN\AdminToolsLibrary\Registry`

Value object que representa uma ferramenta administrativa.

#### Creation

```php
use Grupo3RN\AdminToolsLibrary\Registry\Tool;

// Factory method (recomendado)
$tool = Tool::make([
    'id' => 'telescope',
    'name' => 'Telescope',
    'description' => 'Monitor requests & queries',
    'icon' => '🔭',
    'url' => '/telescope',
    'enabled' => true,
    'package' => 'laravel/telescope',
    'metadata' => ['version' => '5.16'],
]);

// Ou constructor (raro)
$tool = new Tool(
    id: 'telescope',
    name: 'Telescope',
    description: 'Monitor requests & queries',
    icon: '🔭',
    url: '/telescope',
    enabled: true,
    package: 'laravel/telescope',
    metadata: ['version' => '5.16'],
);
```

#### Properties (Readonly)

```php
$tool->id;           // string
$tool->name;         // string
$tool->description;  // string
$tool->icon;         // string
$tool->url;          // string
$tool->enabled;      // bool (default: true)
$tool->package;      // string|null
$tool->metadata;     // array (default: [])
```

#### Methods

```php
// Verificar se habilitada
if ($tool->isEnabled()) { }

// Obter package
$package = $tool->getPackage();  // string|null

// Serializar
$array = $tool->toArray();
// [
//   'id' => 'telescope',
//   'name' => 'Telescope',
//   'description' => '...',
//   'icon' => '🔭',
//   'url' => '/telescope',
//   'enabled' => true,
//   'package' => 'laravel/telescope',
//   'metadata' => [...],
// ]
```

---

### ToolRegistry

**Namespace**: `Grupo3RN\AdminToolsLibrary\Registry`

Container central para gerenciar ferramentas.

#### Get Instance

```php
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

// Via container (recomendado)
$registry = app(ToolRegistry::class);

// Ou via facade (se criada)
$registry = AdminTools::registry();
```

#### Register Tools

```php
// Registrar uma ferramenta
$registry->register($tool);

// Registrar múltiplas
$registry->registerMany([$tool1, $tool2, $tool3]);

// Chaining (não suportado, mas possível)
$registry->register($tool1);
$registry->register($tool2);
```

#### Query Tools

```php
// Obter todas as ferramentas
$all = $registry->all();  // ToolCollection

// Obter ferramenta específica
$telescope = $registry->get('telescope');  // Tool|null

// Verificar existência
if ($registry->has('telescope')) {
    // ...
}

// Contar todas
$count = $registry->all()->count();

// Contar habilitadas
$enabled = $registry->all()->enabled()->count();
```

#### Modify Tools

```php
// Desregistrar uma ferramenta
$registry->unregister('telescope');

// Limpar todas as ferramentas
$registry->clear();
```

#### Discovery Control

```php
// Verificar se auto-discovery está ativo
if ($registry->isAutoDiscoveryEnabled()) {
    // ...
}

// Desabilitar auto-discovery
$registry->disableAutoDiscovery();

// Reabilitar
$registry->enableAutoDiscovery();
```

---

### ToolCollection

**Namespace**: `Grupo3RN\AdminToolsLibrary\Registry`

Collection de Tools com métodos de filtro especializados.

Herda de `Illuminate\Support\Collection`.

#### Creation

```php
use Grupo3RN\AdminToolsLibrary\Registry\ToolCollection;

// Normalmente criada via ToolRegistry::all()
$collection = $registry->all();

// Ou manualmente (raro)
$collection = new ToolCollection([$tool1, $tool2]);
```

#### Filtros Especializados

```php
// Apenas ferramentas habilitadas
$enabled = $registry->all()->enabled();

// Apenas de um package
$telescope = $registry->all()->byPackage('laravel/telescope');

// Encontrar por ID
$tool = $registry->all()->findById('telescope');

// Filtro customizado
$api = $registry->all()->filterByCondition(
    fn($tool) => str_contains($tool->url, 'api')
);
```

#### Standard Collection Methods

```php
// Iterar
$collection->each(fn($tool) => echo $tool->name);

// Mapear
$names = $collection->map(fn($tool) => $tool->name);

// Filtrar
$active = $collection->filter(fn($tool) => $tool->enabled);

// Contar
$count = $collection->count();

// Obter primeiro/último
$first = $collection->first();
$last = $collection->last();

// Array
$array = $collection->all();
```

---

## Contracts

### ToolProvider

**Namespace**: `Grupo3RN\AdminToolsLibrary\Contracts`

Interface que packages implementam para registrar ferramentas.

```php
<?php

namespace Grupo3RN\AdminToolsLibrary\Contracts;

use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

interface ToolProvider
{
    /**
     * Retorna array de ferramentas fornecidas
     *
     * @return array<Tool>
     */
    public function tools(): array;

    /**
     * Registra ferramentas no registry
     *
     * @param ToolRegistry $registry
     * @return void
     */
    public function registerTools(ToolRegistry $registry): void;
}
```

#### Implementation Example

```php
<?php

namespace App\Providers;

use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

class MyToolProvider implements ToolProvider
{
    public function tools(): array
    {
        return [
            Tool::make([
                'id' => 'my-tool',
                'name' => 'My Tool',
                'icon' => '🛠️',
                'url' => '/my-tool',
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

---

### Discoverable

**Namespace**: `Grupo3RN\AdminToolsLibrary\Contracts`

Interface opcional para packages que podem descobrir-se automaticamente.

```php
<?php

namespace Grupo3RN\AdminToolsLibrary\Contracts;

interface Discoverable
{
    /**
     * Verificar se ferramenta está disponível
     *
     * @return bool
     */
    public function isAvailable(): bool;
}
```

---

## Discovery

### ConfigDiscoverer

**Namespace**: `Grupo3RN\AdminToolsLibrary\Discovery`

Descobre ferramentas de `config/admin-tools.php`.

```php
use Grupo3RN\AdminToolsLibrary\Discovery\ConfigDiscoverer;

$discoverer = app(ConfigDiscoverer::class);

// Descobrir
$collection = $discoverer->discover();  // ToolCollection
```

#### How It Works

1. Lê `config('admin-tools.tools')`
2. Para cada classe ToolProvider:
   - Instancia via container
   - Chama `tools()`
   - Retorna array de Tool
3. Consolida em ToolCollection

---

### PackageDiscoverer

**Namespace**: `Grupo3RN\AdminToolsLibrary\Discovery`

Descobre ferramentas de packages instalados que implementam `ToolProvider`.

```php
use Grupo3RN\AdminToolsLibrary\Discovery\PackageDiscoverer;

$discoverer = app(PackageDiscoverer::class);

// Descobrir providers
$providers = $discoverer->discover();  // array<ToolProvider>

// Registrar manualmente
foreach ($providers as $provider) {
    $provider->registerTools($registry);
}
```

#### How It Works

1. Lê `composer installed.json`
2. Para cada package:
   - Procura por ToolProvider via autoload
   - Usa reflection para detectar
3. Retorna array de providers

---

### ManifestDiscoverer

**Namespace**: `Grupo3RN\AdminToolsLibrary\Discovery`

Descobre ferramentas via cache (produção).

```php
use Grupo3RN\AdminToolsLibrary\Discovery\ManifestDiscoverer;

$discoverer = app(ManifestDiscoverer::class);

// Obter manifest
$manifest = $discoverer->discover();  // array

// Reconstruir manifest
$discoverer->rebuildManifest();
```

#### How It Works

1. Lê cache em `bootstrap/cache/admin-tools-manifest.json`
2. Se não existe ou APP_DEBUG=true, reconstrói
3. Retorna array cacheado

---

## Service Provider

### AdminToolsServiceProvider

**Namespace**: `Grupo3RN\AdminToolsLibrary\Providers`

Service provider que registra tudo automaticamente.

```php
// Configuração automática via composer.json
"extra": {
    "laravel": {
        "providers": [
            "Grupo3RN\\AdminToolsLibrary\\Providers\\AdminToolsServiceProvider"
        ]
    }
}
```

#### Methods (Usually Not Called Directly)

```php
public function register(): void
{
    // Registra singletons:
    // - ToolRegistry
    // - ConfigDiscoverer
    // - PackageDiscoverer
    // - ManifestDiscoverer
}

public function boot(): void
{
    // Carrega rotas
    // Carrega views
    // Executa discovery
    // Registra commands
}
```

---

## Controllers

### ToolsViewController

**Namespace**: `Grupo3RN\AdminToolsLibrary\Http\Controllers`

Retorna a view principal com ferramentas.

```php
public function index(ToolRegistry $registry): View
{
    $tools = $registry->all()
        ->enabled()
        ->sortBy('name');

    return view('admin-tools::tools.index', [
        'tools' => $tools,
    ]);
}
```

#### Route

```
GET /tools
```

#### Middleware

- `tools.debug-only` - APP_DEBUG=true
- `auth` - Autenticação
- `only-admin` - Apenas admins

#### Response

```php
// View: resources/views/vendor/admin-tools/tools/index.blade.php
// $tools: ToolCollection
// $count: int
```

---

### ToolsListController

**Namespace**: `Grupo3RN\AdminToolsLibrary\Http\Controllers`

Retorna lista de ferramentas em JSON (API).

```php
public function list(ToolRegistry $registry, Request $request): JsonResponse
{
    $tools = $registry->all()->enabled();

    // Filtrar por package (opcional)
    if ($request->has('package')) {
        $tools = $tools->byPackage($request->get('package'));
    }

    return response()->json([
        'data' => $tools->map(fn(Tool $t) => $t->toArray()),
        'count' => $tools->count(),
    ]);
}
```

#### Route

```
GET /api/v1/tools/list
```

#### Query Parameters

```
?package=laravel/telescope  // Filtrar por package
```

#### Response

```json
{
    "data": [
        {
            "id": "telescope",
            "name": "Telescope",
            "description": "...",
            "icon": "🔭",
            "url": "/telescope",
            "enabled": true,
            "package": "laravel/telescope",
            "metadata": []
        }
    ],
    "count": 3
}
```

---

## Commands

### DiscoverToolsCommand

**Namespace**: `Grupo3RN\AdminToolsLibrary\Console\Commands`

Lista ferramentas descobertas.

```bash
php artisan admin-tools:discover [options]
```

#### Options

```
--rebuild           Reconstruir manifest cache
--clear             Limpar cache antes de descobrir
```

#### Output

```
Discovering admin tools...

+-------+-----------------------+---------------------+----------+
| ID    | Name                  | Package             | Enabled  |
+-------+-----------------------+---------------------+----------+
| tele  | Telescope             | laravel/telescope   | Yes      |
| logs  | Logs                  | opcodesio/log-vwer  | Yes      |
| api   | Documentação API      | dedoc/scramble      | Yes      |
+-------+-----------------------+---------------------+----------+
Found 3 tools
```

---

### ListToolsCommand

**Namespace**: `Grupo3RN\AdminToolsLibrary\Console\Commands`

Lista ferramentas registradas (tabular).

```bash
php artisan admin-tools:list [options]
```

#### Options

```
--enabled           Apenas ferramentas habilitadas
```

#### Output

```
+-------+-----------------------+---------------------+----------+
| ID    | Name                  | URL                 | Package  |
+-------+-----------------------+---------------------+----------+
| tele  | Telescope             | /telescope          | tele...  |
| logs  | Logs                  | /api/logs           | opco...  |
| api   | Documentação API      | /docs/api           | dedo...  |
+-------+-----------------------+---------------------+----------+
```

---

## Configuration

### admin-tools.php

**Path**: `config/admin-tools.php` (após publicar)

```php
return [
    // Auto-discovery de ferramentas
    'auto_discovery' => [
        'enabled' => env('ADMIN_TOOLS_AUTO_DISCOVERY', true),
        'packages' => env('ADMIN_TOOLS_AUTO_DISCOVER_PACKAGES', true),
    ],

    // Middlewares aplicados
    'middleware' => [
        'debug_only' => true,      // APP_DEBUG=true
        'auth_required' => true,   // Autenticado
        'admin_only' => true,      // Apenas admin
    ],

    // Cache de discovery
    'cache' => [
        'enabled' => env('ADMIN_TOOLS_CACHE', false),
        'ttl' => 3600,  // 1 hora
    ],

    // Tool Providers a registrar
    'tools' => [
        App\Providers\AdminToolsBootstrapProvider::class,
    ],
];
```

---

## Exceptions

### ToolNotFoundException

**Namespace**: `Grupo3RN\AdminToolsLibrary\Exceptions`

Lançada quando uma ferramenta não é encontrada.

```php
try {
    $tool = $registry->get('nonexistent');
    if (!$tool) {
        throw new ToolNotFoundException('Tool not found');
    }
} catch (ToolNotFoundException $e) {
    // Handle
}
```

---

### InvalidToolException

**Namespace**: `Grupo3RN\AdminToolsLibrary\Exceptions`

Lançada quando dados da ferramenta são inválidos.

```php
try {
    $tool = Tool::make([
        'id' => '', // Inválido: vazio
    ]);
} catch (InvalidToolException $e) {
    // Handle
}
```

---

## Middleware

### ToolsDebugOnly

**Namespace**: `App\Http\Middleware` (Registrado em bootstrap/app.php)

Verifica se APP_DEBUG=true.

```php
public function handle(Request $request, Closure $next): Response
{
    if (!config('app.debug')) {
        abort(403, 'Ferramentas administrativas disponíveis apenas em modo debug');
    }

    return $next($request);
}
```

#### Registration

```php
// bootstrap/app.php
'tools.debug-only' => ToolsDebugOnly::class,
```

---

## Routes

```php
// Web
Route::prefix('tools')->middleware('tools.debug-only')->group(function () {
    Route::get('login', 'WebLoginController@showLoginForm')->name('login');
    Route::post('login', 'WebLoginController@login');
    Route::post('logout', 'WebLoginController@logout')->middleware('auth')->name('logout');
    Route::get('/', 'ToolsViewController@index')->middleware('auth')->name('tools');
});

// API
Route::prefix('api/v1')
    ->middleware(['auth:sanctum', 'user.ativo', 'senha.trocada', 'only-admin', 'tools.debug-only'])
    ->group(function () {
        Route::get('logs', 'LogsController');
        Route::get('telescope', 'TelescopeController');
        Route::get('docs/api', 'ApiDocsController');
    });
```

---

## Views

### tools/index.blade.php

**Path**: `resources/views/vendor/admin-tools/tools/index.blade.php`

View principal que renderiza ferramentas.

```blade
<div class="tools-grid">
    @forelse($tools as $tool)
        <a href="{{ $tool->url }}" class="tool-card">
            <div class="tool-icon">{{ $tool->icon }}</div>
            <div class="tool-title">{{ $tool->name }}</div>
            <div class="tool-description">{{ $tool->description }}</div>
        </a>
    @empty
        <p>Nenhuma ferramenta disponível</p>
    @endforelse
</div>
```

#### Variables

- `$tools` (ToolCollection) - Ferramentas habilitadas
- `$count` (int) - Número de ferramentas

---

## Helper Functions

```php
// Obter registry (se adicionada)
$registry = admin_tools_registry();

// Obter todas ferramentas
$tools = admin_tools_all();

// Obter habilitadas
$enabled = admin_tools_enabled();
```

---

## Environment Variables

```bash
# Ativar/desativar auto-discovery
ADMIN_TOOLS_AUTO_DISCOVERY=true

# Ativar/desativar descoberta de packages
ADMIN_TOOLS_AUTO_DISCOVER_PACKAGES=true

# Ativar cache
ADMIN_TOOLS_CACHE=false

# TTL do cache (segundos)
ADMIN_TOOLS_CACHE_TTL=3600

# APP_DEBUG (controla visibilidade)
APP_DEBUG=true
```

---

## Testing Utilities

```php
// No seu teste
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;
use Grupo3RN\AdminToolsLibrary\Registry\Tool;

public function test_something()
{
    $registry = app(ToolRegistry::class);
    
    $registry->register(Tool::make([
        'id' => 'test',
        'name' => 'Test',
        'icon' => '🧪',
        'url' => '/test',
    ]));
    
    $this->assertTrue($registry->has('test'));
}
```

---

**Ver também**: [ARQUITETURA.md](ARQUITETURA.md) para diagramas e fluxos.
