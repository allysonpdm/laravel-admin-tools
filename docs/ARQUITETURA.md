# 🏗️ Arquitetura - Admin Tools Library

## 📊 Visão Geral

Admin Tools Library é um pacote Laravel que fornece um registry de ferramentas administrativas com discovery automático.

```
┌─────────────────────────────────────────────────────────┐
│                   Application                           │
│                                                          │
│  ┌──────────────────────────────────────────────────┐  │
│  │         ToolRegistry (Singleton)                 │  │
│  │  • Armazena todas as ferramentas                │  │
│  │  • Gerencia habilitação/desabilitação          │  │
│  │  • Fornece métodos de filtro                   │  │
│  └──────────────────────────────────────────────────┘  │
│           ↑          ↑                    ↑             │
│  ┌────────┴──────────┼────────────────────┴──────┐    │
│  │       Discovery    │                           │    │
│  │       Process      │                           │    │
│  └────────┬──────────┬┴────────────────────────────┘   │
│           │          │                                  │
│     ┌─────▼─┐   ┌────▼──────┐   ┌──────────────┐      │
│     │ Config │   │ Package   │   │ Manifest     │      │
│     │Discover│   │Discoverer │   │Discoverer    │      │
│     └────────┘   └───────────┘   └──────────────┘      │
│          │             │                  │            │
│          ├─────────────┼──────────────────┤            │
│          │             │                  │            │
│    config/        ToolProvider       manifest          │
│    admin-tools    implementations    cache             │
└─────────────────────────────────────────────────────────┘
```

---

## 🎯 Componentes Principais

### 1. Tool (Value Object)

**Arquivo**: `src/Registry/Tool.php`

Representa uma ferramenta individual. Value object imutável.

```php
Tool::make([
    'id' => 'telescope',
    'name' => 'Telescope',
    'description' => 'Monitor requests...',
    'icon' => '🔭',
    'url' => '/telescope',
    'enabled' => true,
    'package' => 'laravel/telescope',
    'metadata' => ['version' => '5.16'],
])
```

**Propriedades**:
- `id` (string, readonly) - Identificador único
- `name` (string, readonly) - Nome para exibição
- `description` (string, readonly) - Descrição curta
- `icon` (string, readonly) - Emoji ou ícone
- `url` (string, readonly) - Rota para acessar
- `enabled` (bool, readonly) - Se visível
- `package` (string|null, readonly) - Package que fornece
- `metadata` (array, readonly) - Dados customizados

**Métodos**:
- `static make(array): self` - Factory method
- `toArray(): array` - Serializar para array
- `isEnabled(): bool` - Verificar se ativa
- `getPackage(): ?string` - Obter package

---

### 2. ToolRegistry (Container)

**Arquivo**: `src/Registry/ToolRegistry.php`

Container central que armazena e gerencia ferramentas.

```php
$registry = app(ToolRegistry::class);

// Registrar uma ferramenta
$registry->register($tool);

// Registrar múltiplas
$registry->registerMany([$tool1, $tool2]);

// Obter todas
$all = $registry->all();  // ToolCollection

// Obter específica
$telescope = $registry->get('telescope');  // Tool|null

// Verificar existência
if ($registry->has('telescope')) { ... }

// Desregistrar
$registry->unregister('telescope');

// Limpar todas
$registry->clear();
```

**Internamente**:
- Armazenado como `array<string, Tool>`
- Chave é o `id` da tool
- Singleton via Laravel container
- Auto-discovery executada no boot

---

### 3. ToolCollection (Collection)

**Arquivo**: `src/Registry/ToolCollection.php`

Collection com métodos de filtro específicos.

```php
$collection = $registry->all();

// Filtrar apenas habilitadas
$collection->enabled();

// Filtrar por package
$collection->byPackage('laravel/telescope');

// Buscar específica
$collection->findById('telescope');

// Filtro customizado
$collection->filterByCondition(fn($tool) => 
    str_contains($tool->url, 'api')
);

// Métodos de collection padrão
$collection->map(fn($tool) => $tool->toArray());
$collection->filter(...);
$collection->count();
```

Herda de `Illuminate\Support\Collection`.

---

### 4. ToolProvider (Interface)

**Arquivo**: `src/Contracts/ToolProvider.php`

Interface que pacotes implementam para registrar ferramentas.

```php
interface ToolProvider
{
    /**
     * Retorna array de ferramentas
     * @return array<Tool>
     */
    public function tools(): array;

    /**
     * Registra ferramentas no registry
     */
    public function registerTools(ToolRegistry $registry): void;
}
```

**Implementação Típica**:

```php
class MyToolProvider implements ToolProvider
{
    public function tools(): array
    {
        return [
            Tool::make(['id' => 'my-tool', ...]),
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

## 🔍 Discovery System

### Três Estratégias de Discovery

#### 1. ConfigDiscoverer

**Arquivo**: `src/Discovery/ConfigDiscoverer.php`

Descobre ferramentas definidas em `config/admin-tools.php`.

```php
$discoverer = app(ConfigDiscoverer::class);
$tools = $discoverer->discover();  // ToolCollection

// Interage com config['tools'] array
// Cada item é uma classe ToolProvider
// Instancia e chama methods
```

**Fluxo**:
```
1. Lê config/admin-tools.php
2. Acessa array 'tools'
3. Para cada classe ToolProvider:
   - Instancia via container
   - Chama tools()
   - Retorna array de Tool
4. Retorna ToolCollection consolidada
```

#### 2. PackageDiscoverer

**Arquivo**: `src/Discovery/PackageDiscoverer.php`

Descobre ferramentas de packages instalados que implementam `ToolProvider`.

```php
$discoverer = app(PackageDiscoverer::class);
$providers = $discoverer->discover();  // array<ToolProvider>

// Procura em packages instalados
// Encontra classes que implementam ToolProvider
// Via reflection ou manifest
```

**Fluxo**:
```
1. Lê composer installed.json
2. Para cada package:
   - Verifica se tem ToolProvider
   - Via autoload e reflection
3. Instancia providers
4. Retorna array pronto para registrar
```

**Uso**:
```php
$providers = app(PackageDiscoverer::class)->discover();
foreach ($providers as $provider) {
    $provider->registerTools($registry);
}
```

#### 3. ManifestDiscoverer

**Arquivo**: `src/Discovery/ManifestDiscoverer.php`

Cache de discovery para produção (performance).

```php
$discoverer = app(ManifestDiscoverer::class);
$manifest = $discoverer->discover();  // array

// Usa Laravel's package manifest
// Cacheado em bootstrap/cache/
// Rebuildiable via command
```

---

## 🔄 Fluxo de Execução (Boot)

### 1. Application Bootstrap

```
Application::create()
    ↓
Providers loaded from config/app.php
    ↓
AdminToolsServiceProvider::boot()
```

### 2. Service Provider Boot

**Arquivo**: `src/Providers/AdminToolsServiceProvider.php`

```php
public function boot(): void
{
    // 1. Registrar singleton registry
    $this->app->singleton(ToolRegistry::class, ...);
    
    // 2. Registrar discoverers
    $this->app->singleton(ConfigDiscoverer::class);
    $this->app->singleton(PackageDiscoverer::class);
    
    // 3. Carregar rotas
    $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
    
    // 4. Carregar views
    $this->loadViewsFrom(__DIR__.'/../../resources/views', 'admin-tools');
    
    // 5. Executar discovery
    $this->discoverAndRegisterTools();
    
    // 6. Registrar commands
    if ($this->app->runningInConsole()) {
        $this->commands([DiscoverToolsCommand::class, ...]);
    }
}

private function discoverAndRegisterTools(): void
{
    $registry = $this->app->make(ToolRegistry::class);
    
    // Config discovery
    $configTools = $this->app->make(ConfigDiscoverer::class)->discover();
    foreach ($configTools as $tool) {
        $registry->register($tool);
    }
    
    // Package discovery
    if ($this->shouldDiscoverPackages()) {
        $providers = $this->app->make(PackageDiscoverer::class)->discover();
        foreach ($providers as $provider) {
            $provider->registerTools($registry);
        }
    }
}
```

### 3. Requisição HTTP

```
GET /tools
    ↓
Middleware: tools.debug-only
    ├─ if (APP_DEBUG === false) return 403
    └─ if (APP_DEBUG === true) continue
    ↓
Middleware: auth
    ├─ if (!authenticated) redirect to login
    └─ if (authenticated) continue
    ↓
Middleware: only-admin
    ├─ if (!isAdmin) return 403
    └─ if (isAdmin) continue
    ↓
ToolsViewController::index()
    ├─ Get registry: app(ToolRegistry::class)
    ├─ Get tools: $registry->all()->enabled()
    └─ Return view('admin-tools::tools.index', ['tools' => $tools])
    ↓
View renders dynamically
    └─ @foreach ($tools as $tool)
        <a href="{{ $tool->url }}">{{ $tool->icon }} {{ $tool->name }}</a>
       @endforeach
```

---

## 📁 Estrutura de Diretórios

```
src/
├── Registry/
│   ├── Tool.php              # Value object (50 linhas)
│   ├── ToolRegistry.php      # Container (100 linhas)
│   └── ToolCollection.php    # Collection (60 linhas)
│
├── Contracts/
│   ├── ToolProvider.php      # Interface (15 linhas)
│   └── Discoverable.php      # Interface (10 linhas)
│
├── Discovery/
│   ├── PackageDiscoverer.php # Descobre packages (80 linhas)
│   ├── ConfigDiscoverer.php  # Descobre config (60 linhas)
│   └── ManifestDiscoverer.php # Cache (50 linhas)
│
├── Providers/
│   └── AdminToolsServiceProvider.php (120 linhas)
│
├── Http/
│   └── Controllers/
│       ├── ToolsViewController.php   # Retorna view (30 linhas)
│       └── ToolsListController.php   # API JSON (30 linhas)
│
├── Console/
│   └── Commands/
│       ├── DiscoverToolsCommand.php  # Artisan (50 linhas)
│       └── ListToolsCommand.php      # Artisan (40 linhas)
│
└── Exceptions/
    ├── ToolNotFoundException.php
    └── InvalidToolException.php

config/
└── admin-tools.php              # Configuração (30 linhas)

resources/views/
├── tools/
│   └── index.blade.php          # View principal (40 linhas)
└── partials/
    └── toolbar.blade.php        # Componente toolbar (20 linhas)

routes/
└── web.php                       # Rotas (15 linhas)

tests/
├── Unit/
│   ├── Registry/
│   │   ├── ToolTest.php
│   │   ├── ToolRegistryTest.php
│   │   └── ToolCollectionTest.php
│   └── Discovery/
│       ├── ConfigDiscovererTest.php
│       └── PackageDiscovererTest.php
└── Feature/
    ├── ToolsViewTest.php
    └── AutoDiscoveryTest.php
```

---

## 🔐 Segurança

### Middleware Chain

```
Request
    ↓
1. tools.debug-only
   └─ if (!config('app.debug')) abort(403)
    ↓
2. auth
   └─ if (!auth()->check()) redirect('login')
    ↓
3. only-admin
   └─ if (!auth()->user()->isAdmin()) abort(403)
    ↓
Controller
```

**Nota**: `tools.debug-only` é **última** verificação (após auth).

### Proteções

- ✅ **APP_DEBUG**: Ativa apenas em desenvolvimento
- ✅ **Autenticação**: Requer login
- ✅ **Autorização**: Apenas admins
- ✅ **CSRF**: Proteção nativa do Laravel
- ✅ **XSS**: Views escapadas com Blade
- ✅ **Injeção**: Sem queries, sem SQL

---

## 🎯 Padrões de Design

### 1. Registry Pattern
Centralizar todas as ferramentas em um único container.

**Benefício**: Ponto único de verdade, fácil iterar

### 2. Factory Pattern
`Tool::make()` cria value objects.

**Benefício**: Construção simples, consistente

### 3. Service Provider Pattern
Discovery executa no boot.

**Benefício**: Automático, sem configuração manual

### 4. Middleware Pipeline
Segurança em camadas.

**Benefício**: Separação de responsabilidades

### 5. Interface Segregation
`ToolProvider` é contrato mínimo.

**Benefício**: Packages implementam só o necessário

---

## 🔄 Extensibilidade

### Adicionar Nova Ferramenta

```php
// 1. Criar provider
class MyCustomToolProvider implements ToolProvider {
    public function tools(): array {
        return [Tool::make(['id' => 'my-tool', ...])];
    }
    public function registerTools(ToolRegistry $registry): void {
        foreach ($this->tools() as $tool) {
            $registry->register($tool);
        }
    }
}

// 2. Registrar em config/admin-tools.php
'tools' => [
    App\Providers\MyCustomToolProvider::class,
],

// 3. Pronto! Aparece no painel
```

### Customizar View

```php
// 1. Publicar assets
php artisan vendor:publish --provider="..."

// 2. Editar: resources/views/vendor/admin-tools/tools/index.blade.php
@foreach($tools as $tool)
    <!-- Customizar renderização -->
@endforeach
```

### Customizar Config

```php
// 1. Publicar: config/admin-tools.php

// 2. Editar variáveis de ambiente
ADMIN_TOOLS_AUTO_DISCOVERY=true
ADMIN_TOOLS_CACHE=false
```

---

## 📈 Performance

### Discovery (Boot Time)
- **Com cache**: ~1-2ms
- **Sem cache (fresh)**: ~10-15ms
- **Total overhead**: <5ms em produção

### Runtime (Request)
- **Registry lookup**: O(1) - array key access
- **Collection filter**: O(n) - apenas tools habilitadas
- **View render**: <1ms - simples loop

### Memory
- **Registry**: ~5KB (típico com 3-5 tools)
- **Collection**: ~2KB
- **Total**: <10KB

---

## 🧪 Testing

### Unit Tests
```php
// Test Tool creation
$tool = Tool::make(['id' => 'test', ...]);
$this->assertEquals('test', $tool->id);

// Test Registry CRUD
$registry->register($tool);
$this->assertTrue($registry->has('test'));

// Test Collection filtering
$all = $registry->all();
$this->assertCount(1, $all->enabled());
```

### Feature Tests
```php
// Test view rendering
$response = $this->get('/tools');
$response->assertSee('Telescope');

// Test middleware
$response = $this->withoutMiddleware('auth')->get('/tools');
$response->assertSee('Telescope');  // Still works

// Test APP_DEBUG=false
Config::set('app.debug', false);
$response = $this->get('/tools');
$response->assertStatus(403);
```

---

## 🔗 Dependências Internas

```
Tool
    ↑
ToolRegistry ← ToolCollection
    ↑
Discovery
    ├── ConfigDiscoverer (lê Tools via ToolProvider)
    ├── PackageDiscoverer (lê ToolProvider)
    └── ManifestDiscoverer (cache)
    ↑
AdminToolsServiceProvider
    ├── Carrega rotas
    ├── Carrega views
    ├── Registra commands
    └── Executa discovery
```

---

## 📚 Referências Externas

- [Laravel Service Providers](https://laravel.com/docs/13.x/providers)
- [Package Development](https://laravel.com/docs/13.x/packages)
- [Collections](https://laravel.com/docs/13.x/collections)
- [Testing](https://laravel.com/docs/13.x/testing)
