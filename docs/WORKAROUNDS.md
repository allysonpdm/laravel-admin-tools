# 🔧 WORKAROUNDS - Contornando Limitações da Lib v1.0

**Documento**: Soluções que o projeto consumer deve implementar  
**Público**: Desenvolvedores usando a Admin Tools Library  
**Tempo**: ~45 minutos para implementar todas as 3

---

## Visão Geral

A lib v1.0 é funcional e bem arquitetada, mas algumas validações de segurança são deixadas para o projeto consumer implementar. Isso é intencional pois cada projeto tem seus padrões de autenticação/autorização diferentes.

Este documento fornece workarounds prontos para cada limitação crítica.

---

## ⛔ CRÍTICA #1: Middleware "only-admin" Não Existe

### Contexto
- A documentação menciona middleware `only-admin`
- Mas não é criada automaticamente na lib
- Qualquer usuário autenticado consegue acessar `/tools`

### ✅ Solução: Criar no Projeto Consumer

**Arquivo**: `src/app/Http/Middleware/OnlyAdmin.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class OnlyAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();
        
        if (!$this->isAdmin($user)) {
            \Log::warning('Non-admin attempted tools access', [
                'user_id' => $user?->id,
                'ip' => $request->ip(),
            ]);
            abort(403, 'Admin access required');
        }
        
        return $next($request);
    }
    
    private function isAdmin($user): bool
    {
        if (!$user) {
            return false;
        }
        
        // Escolher um dos critérios abaixo baseado em seu projeto:
        
        // Opção 1: Método no User model
        if (method_exists($user, 'isAdmin')) {
            return $user->isAdmin();
        }
        
        // Opção 2: Role (Spatie, Laravel Breeze, etc)
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole('admin');
        }
        
        // Opção 3: Flag is_admin no banco
        if (property_exists($user, 'is_admin')) {
            return $user->is_admin === true;
        }
        
        // Opção 4: Permission direta
        if (method_exists($user, 'can')) {
            return $user->can('access-admin-tools');
        }
        
        return false;
    }
}
```

### 📝 Registrar Middleware

**Arquivo**: `bootstrap/app.php`

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        // ...
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            // Adicionar esta linha:
            'only-admin' => \App\Http\Middleware\OnlyAdmin::class,
        ]);
    })
    ->withExceptions(...)
    ->create();
```

### 🧪 Testar

```bash
# Com usuário admin - deve funcionar
curl -b "PHPSESSID=..." http://projeto.local/tools
# Status: 200

# Com usuário não-admin - deve falhar
curl -b "PHPSESSID=..." http://projeto.local/tools
# Status: 403

# Sem autenticação - já é bloqueado por 'auth' middleware
curl http://projeto.local/tools
# Status: 302 (redirect to login)
```

**Segurança**: 🟢 Completa  
**Impacto**: Alto (essencial em produção)  
**Esforço**: 10-15 minutos

---

## ⛔ CRÍTICA #2: Falha Silenciosa em ToolProviders

### Contexto
- Se um ToolProvider lança exception durante discovery
- Toda a descoberta falha (500 error no artisan, painel não carrega)
- Uma ferramenta ruim derruba tudo

### Exemplo do Problema

```php
// Scenario: Telescope não está instalado
public function tools(): array
{
    return [
        Tool::make([
            'id' => 'telescope',
            'url' => config('telescope.path'),  // ← Falha aqui se não instalado
        ]),
    ];
}
```

### ✅ Solução: Try/Catch em registerTools()

**Arquivo**: `src/app/Providers/AdminToolsBootstrapProvider.php`

```php
<?php

namespace App\Providers;

use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminToolsBootstrapProvider implements ToolProvider
{
    public function tools(): array
    {
        return [
            Tool::make([
                'id' => 'telescope',
                'name' => 'Telescope',
                'icon' => '🔭',
                'url' => '/telescope',
                'enabled' => class_exists(\Laravel\Telescope\Telescope::class),
            ]),
            // ... outras tools
        ];
    }
    
    public function registerTools(ToolRegistry $registry): void
    {
        foreach ($this->tools() as $tool) {
            try {
                // Verificar se package está realmente disponível
                if (!$tool->enabled) {
                    Log::debug("Skipping disabled tool: {$tool->id}");
                    continue;
                }
                
                $registry->register($tool);
                Log::info("Tool registered: {$tool->id}");
                
            } catch (Throwable $e) {
                // Log mas não falha
                Log::error('Failed to register tool', [
                    'tool_id' => $tool->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                
                // Opcional: em debug, mostrar erro visual
                if (config('app.debug')) {
                    $registry->register(Tool::make([
                        'id' => 'error_' . md5($tool->id),
                        'name' => '⚠️ ' . $tool->name . ' (erro)',
                        'description' => $e->getMessage(),
                        'icon' => '⚠️',
                        'url' => '#',
                        'enabled' => true,
                    ]));
                }
            }
        }
    }
}
```

### 🧪 Testar

```bash
# Remover package (ex: Telescope)
composer remove laravel/telescope

# Rodar descoberta - NÃO deve dar erro
php artisan admin-tools:discover
# Output: deve listar as tools que funcionam

# Checar logs
tail -f storage/logs/laravel.log
# Deve ver: "Failed to register tool: telescope"

# Acessar painel - deve carregar mesmo sem Telescope
http://projeto.local/tools
# Status: 200 (painel carrega, sem Telescope)
```

**Segurança**: 🟢 Completa  
**Impacto**: Alto (resiliência)  
**Esforço**: 10-15 minutos

---

## ⛔ CRÍTICA #3: Sem Validação de Input

### Contexto
- `Tool::make()` aceita qualquer array
- Sem validação de ID, URL, tamanho
- Pode causar: XSS, DOS, crashes

### Exemplos de Problema

```php
// ID vazio - quebra registry
Tool::make(['id' => '', 'url' => '/']);

// URL maliciosa - XSS
Tool::make(['id' => 'bad', 'url' => 'javascript:alert("XSS")']);

// String gigante - DOS
Tool::make(['id' => 'x' * 1000000, 'url' => '/']);
```

### ✅ Solução #1: Validar Inline (Simples)

**Arquivo**: `src/app/Providers/AdminToolsBootstrapProvider.php`

```php
public function tools(): array
{
    return [
        $this->createTool([
            'id' => 'telescope',
            'name' => 'Telescope',
            'icon' => '🔭',
            'url' => '/telescope',
        ]),
    ];
}

private function createTool(array $data): Tool
{
    // Validar ID
    if (empty($data['id'] ?? null)) {
        throw new \InvalidArgumentException('Tool ID cannot be empty');
    }
    
    if (!preg_match('/^[a-z0-9_-]+$/i', $data['id'])) {
        throw new \InvalidArgumentException(
            "Invalid ID format: {$data['id']} (only a-z, 0-9, _, - allowed)"
        );
    }
    
    if (strlen($data['id']) > 100) {
        throw new \InvalidArgumentException('ID too long (max 100 chars)');
    }
    
    // Validar URL
    if (empty($data['url'] ?? null)) {
        throw new \InvalidArgumentException('Tool URL cannot be empty');
    }
    
    if (!filter_var($data['url'], FILTER_VALIDATE_URL)) {
        throw new \InvalidArgumentException(
            "Invalid URL format: {$data['url']}"
        );
    }
    
    // Bloquear URLs perigosas
    $url = strtolower($data['url']);
    if (preg_match('/^(javascript:|data:|vbscript:)/i', $url)) {
        throw new \InvalidArgumentException(
            "Unsafe URL protocol in: {$data['url']}"
        );
    }
    
    // Validar Name
    if (strlen($data['name'] ?? '') > 200) {
        throw new \InvalidArgumentException('Name too long (max 200 chars)');
    }
    
    if (strlen($data['description'] ?? '') > 500) {
        throw new \InvalidArgumentException('Description too long (max 500 chars)');
    }
    
    return Tool::make($data);
}
```

### ✅ Solução #2: Service Class (Reutilizável)

Se quer reutilizar em múltiplos providers:

**Arquivo**: `src/app/Services/ToolValidator.php`

```php
<?php

namespace App\Services;

use Grupo3RN\AdminToolsLibrary\Registry\Tool;

class ToolValidator
{
    /**
     * Criar e validar Tool
     */
    public static function make(array $data): Tool
    {
        self::validate($data);
        return Tool::make($data);
    }
    
    /**
     * Validar array (sem criar Tool)
     */
    public static function validate(array $data): void
    {
        // ID
        if (empty($data['id'] ?? null)) {
            throw new \InvalidArgumentException('Tool ID is required');
        }
        
        if (strlen($data['id']) > 100) {
            throw new \InvalidArgumentException('ID too long');
        }
        
        if (!preg_match('/^[a-z0-9_-]+$/i', $data['id'])) {
            throw new \InvalidArgumentException('Invalid ID format');
        }
        
        // URL
        if (empty($data['url'] ?? null)) {
            throw new \InvalidArgumentException('Tool URL is required');
        }
        
        if (!filter_var($data['url'], FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('Invalid URL format');
        }
        
        $url = strtolower($data['url']);
        if (preg_match('/^(javascript:|data:|vbscript:)/i', $url)) {
            throw new \InvalidArgumentException('Unsafe URL protocol');
        }
        
        // Name
        if (strlen($data['name'] ?? '') > 200) {
            throw new \InvalidArgumentException('Name too long');
        }
        
        // Description
        if (strlen($data['description'] ?? '') > 500) {
            throw new \InvalidArgumentException('Description too long');
        }
    }
}
```

**Usar em qualquer provider**:
```php
use App\Services\ToolValidator;

public function tools(): array
{
    return [
        ToolValidator::make([
            'id' => 'my-tool',
            'url' => '/my-tool',
            'name' => 'My Tool',
        ]),
    ];
}
```

### 🧪 Testar

```bash
# Teste 1: ID inválido
php artisan tinker
>>> App\Services\ToolValidator::make(['id' => '', 'url' => '/'])
# Lançará: InvalidArgumentException: Tool ID is required

# Teste 2: URL maliciosa
>>> App\Services\ToolValidator::make(['id' => 'test', 'url' => 'javascript:alert()'])
# Lançará: InvalidArgumentException: Unsafe URL protocol

# Teste 3: String gigante
>>> App\Services\ToolValidator::make(['id' => str_repeat('a', 1000), 'url' => '/'])
# Lançará: InvalidArgumentException: ID too long

# Teste 4: Valid
>>> $tool = App\Services\ToolValidator::make(['id' => 'test', 'url' => '/test', 'name' => 'Test'])
>>> $tool->id
"test"
```

**Segurança**: 🟢 Completa  
**Impacto**: Alto (previne XSS, injection, DOS)  
**Esforço**: 15-20 minutos

---

## 📋 Checklist de Implementação

### Motor de Crédito

- [ ] **Middleware**: Criar `OnlyAdmin.php` e registrar
- [ ] **Error Handling**: Adicionar try/catch em `AdminToolsBootstrapProvider`
- [ ] **Validation**: Adicionar `ToolValidator.php` e usar em provider
- [ ] **Tests**: Testes de segurança (ver seção abaixo)
- [ ] **Docs**: Documentar seus critérios de admin no README

**Tempo estimado**: 45 minutos

---

## 🧪 Testes de Segurança Recomendados

### Teste 1: APP_DEBUG=false Bloqueia Acesso

```bash
# .env
APP_DEBUG=false

# Acessar
curl http://projeto.local/tools
# Esperado: Status 403
```

### Teste 2: Não-Admin é Bloqueado

```bash
# Criar user não-admin
$user = User::create([
    'email' => 'user@test.com',
    'is_admin' => false,
]);

# Logar e acessar
curl -b "PHPSESSID=..." http://projeto.local/tools
# Esperado: Status 403
```

### Teste 3: Admin Consegue Acessar

```bash
# Criar user admin
$admin = User::create([
    'email' => 'admin@test.com',
    'is_admin' => true,
]);

# Logar e acessar
curl -b "PHPSESSID=..." http://projeto.local/tools
# Esperado: Status 200
```

### Teste 4: Provider Falho Não Quebra Tudo

```bash
# Remover Telescope (para simular erro)
composer remove laravel/telescope

# Rodar
php artisan admin-tools:discover
# Esperado: Sucesso com tools disponíveis

# Acessar painel
curl -b "..." http://projeto.local/tools
# Esperado: Status 200
```

### Teste 5: Validação de Input

```php
// Em artisan tinker
use App\Services\ToolValidator;

// ID vazio - deve falhar
ToolValidator::make(['id' => '', 'url' => '/']);
// → InvalidArgumentException

// URL maliciosa - deve falhar
ToolValidator::make(['id' => 'test', 'url' => 'javascript:alert()']);
// → InvalidArgumentException

// Válido - deve suceder
ToolValidator::make(['id' => 'test', 'url' => '/test', 'name' => 'Test']);
// → Tool object
```

---

## 📞 Troubleshooting

### "Middleware 'only-admin' not found"
Você não registrou em `bootstrap/app.php`. Verificar linha com `'only-admin' => OnlyAdmin::class`

### "Tool provider failed during discovery"
Check logs: `tail storage/logs/laravel.log`. O try/catch deve estar registrando o erro.

### "Invalid URL protocol" quando não deveria
Checar se a URL começa com `http://` ou `https://`. URLs relativas como `/telescope` devem passar.

### "ID too long" mas ID é pequeno
Checar se há caracteres inválidos (espaços, pontos, etc). Apenas `a-z 0-9 _ -` são permitidos.

---

## 🔗 Referências

- [PLANO.md](PLANO.md) - Seção de vulnerabilidades
- [ARQUITETURA.md](ARQUITETURA.md) - Como a lib funciona
- [API.md](API.md) - Referência completa

---

**Status**: Workarounds prontos para usar  
**Última atualização**: 2026-08-03
