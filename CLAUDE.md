# Claude Coding Guidelines - Laravel Admin Tools Library

**Project**: Admin Tools Library  
**Repo**: `/srv/http/3RN/laravel-admin-tools`  
**Status**: Planejamento → Implementação  
**Tech**: PHP 8.5+, Laravel 13+, PHPUnit

---

## 🎯 Project Overview

Package Laravel reutilizável que fornece um painel administrativo com ferramentas (Telescope, Log Viewer, Documentação API) que se auto-registram quando instaladas.

**Key Files**:
- Plano completo: `docs/PLANO.md`
- Arquitetura: `docs/ARQUITETURA.md`
- Instalação: `docs/INSTALACAO.md`
- Desenvolvimento: `docs/DESENVOLVIMENTO.md`
- API Reference: `docs/API.md`

---

## 📋 Code Standards

### Namespace & Structure

```php
// Namespace
namespace Grupo3RN\AdminToolsLibrary\Registry;

// Imports
use Illuminate\Support\Collection;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;

// Class
final class ToolRegistry { }
```

### Type Hints (Always)

```php
// ✅ Always
public function register(Tool $tool): void { }
public function all(): ToolCollection { }

// ❌ Never
public function register($tool) { }
```

### Docblocks (Public Methods)

```php
/**
 * Registra uma ferramenta no registry
 *
 * @param Tool $tool
 * @return void
 * @throws InvalidToolException
 */
public function register(Tool $tool): void
{
    //
}
```

### No Comments on WHAT

```php
// ❌ Don't write what code does
$this->registry->register($tool);  // Register tool

// ✅ Write WHY if non-obvious
// Registry is singleton to ensure one source of truth across discovery
$registry = app(ToolRegistry::class);
```

### Readonly Properties

Use readonly for immutability:

```php
final class Tool
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $icon,
        public readonly string $url,
    ) {}
}
```

---

## 🧪 Testing Requirements

### Coverage Target: 80%+

- ✅ Unit: Registry, Collections, Value Objects
- ✅ Feature: Views, Discovery, Middleware
- ✅ Integration: Full boot lifecycle

### Test File Naming

```
tests/Unit/Registry/ToolTest.php
tests/Unit/Registry/ToolRegistryTest.php
tests/Unit/Discovery/ConfigDiscovererTest.php
tests/Feature/ToolsViewTest.php
```

### Test Structure

```php
<?php

namespace Grupo3RN\AdminToolsLibrary\Tests\Unit\Registry;

use PHPUnit\Framework\TestCase;
use Grupo3RN\AdminToolsLibrary\Registry\Tool;

class ToolTest extends TestCase
{
    public function test_create_tool_with_make()
    {
        $tool = Tool::make(['id' => 'test', ...]);
        $this->assertEquals('test', $tool->id);
    }
}
```

### Feature Tests

```php
<?php

namespace Grupo3RN\AdminToolsLibrary\Tests\Feature;

use Orchestra\Testbench\TestCase;
use Grupo3RN\AdminToolsLibrary\Providers\AdminToolsServiceProvider;

class ToolsViewTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [AdminToolsServiceProvider::class];
    }

    public function test_view_renders(): void
    {
        $response = $this->actingAsAdmin()->get('/tools');
        $response->assertStatus(200);
        $response->assertSee('Telescope');
    }
}
```

---

## 🎨 Architecture Patterns

### Registry Pattern (Not Service Locator)

```php
// ✅ Correct: Central registry
$registry = app(ToolRegistry::class);
$registry->register($tool);

// ❌ Avoid: Distributed
app('my-tool-service')->register($tool);
```

### Factory Pattern

```php
// ✅ Factory method
$tool = Tool::make(['id' => 'test', ...]);

// ❌ Direct construction (only when necessary)
new Tool(id: 'test', ...);
```

### Value Objects (Immutable)

```php
// ✅ Immutable
final class Tool
{
    public readonly string $id;
}

// ❌ Mutable
class Tool
{
    public $id;  // Can be changed
}
```

### Interface Segregation

```php
// ✅ Single responsibility
interface ToolProvider
{
    public function tools(): array;
    public function registerTools(ToolRegistry $registry): void;
}

// ❌ Too much
interface ToolProvider
{
    public function tools(): array;
    public function validate(): bool;
    public function render(): string;
    public function log(): void;
}
```

---

## 🔐 Security First

### Always Validate Input

```php
// ✅ Type hints as validation
public function register(Tool $tool): void
{
    // $tool is guaranteed to be Tool
}

// ✅ Validate arrays
$data = array_merge(
    ['id' => '', 'name' => ''],
    $attributes
);
```

### Middleware is Security Boundary

```php
// ✅ Middleware in routing
Route::get('/tools', ...)
    ->middleware('tools.debug-only')
    ->middleware('auth')
    ->middleware('only-admin');

// ❌ Security checks in controller
public function index()
{
    if (!auth()->user()->isAdmin()) {  // Too late
        abort(403);
    }
}
```

### No Hardcoded Secrets

```php
// ✅ Use env()
$secret = env('ADMIN_SECRET');

// ❌ Never hardcode
$secret = 'my-secret-123';
```

---

## 📦 Dependency Management

### Minimal Dependencies

Package requires **only**:
- illuminate/support
- illuminate/http
- illuminate/routing
- illuminate/view

**No** external packages for core functionality.

### Optional Integration

Packages like Telescope, Log-Viewer are **optional** - detected at runtime.

```php
// ✅ Graceful fallback
if (class_exists(\Laravel\Telescope\Telescope::class)) {
    // Register telescope tool
}
```

---

## 🔄 Workflow Guidelines

### 1. Before Starting Work

- Read [docs/PLANO.md](docs/PLANO.md) for phase scope
- Check existing tests to understand patterns
- Verify symlink is working: `ls -la src/vendor/grupo3rn/admin-tools-library/`

### 2. During Development

```bash
# Edit library
vim src/Registry/Tool.php

# Run local tests
./vendor/bin/phpunit tests/Unit/Registry/ToolTest.php

# Test in motor-credito
cd ../motor-credito.local/src
php artisan admin-tools:discover
php artisan serve
```

### 3. Before Committing

```bash
# Run all tests
./vendor/bin/phpunit

# Check coverage
./vendor/bin/phpunit --coverage-text

# Verify code style (if configured)
./vendor/bin/phpcs src/ --standard=PSR12
```

### 4. Commit Message Format

```
feat: Add PackageDiscoverer class

- Discover ToolProvider implementations in installed packages
- Use composer installed.json as source
- Support reflection-based detection
- Add unit tests with 100% coverage
- Update ARQUITETURA.md

Fixes #123
```

Formats:
- `feat:` New feature
- `fix:` Bug fix
- `docs:` Documentation
- `test:` Test additions
- `refactor:` Code reorganization
- `chore:` Build, deps, etc.

---

## 🚨 Code Review Checklist

Before submitting PR:

- [ ] All tests passing (`./vendor/bin/phpunit`)
- [ ] Coverage >= 80% (`--coverage-text`)
- [ ] No debugging code left (`dd()`, `die()`, `var_dump()`)
- [ ] Type hints on all parameters and returns
- [ ] Public methods have docblocks
- [ ] No hardcoded values (use config, env)
- [ ] Tested in motor-credito (`php artisan admin-tools:discover`)
- [ ] Commit messages clear and descriptive
- [ ] No breaking changes (semver)
- [ ] Updated relevant docs in `docs/`

---

## 📊 Important Metrics

| Metric | Target | How to Check |
|--------|--------|--------------|
| Test Coverage | 80%+ | `phpunit --coverage-text` |
| Lines of Code | <2000 | `find src -name "*.php" \| xargs wc -l` |
| External Deps | 0 | `composer show` |
| Boot Time (+) | <5ms | PHP profiling |
| No Errors | 0 | `phpstan analyse src/` |

**(+)** Overhead of discovery/registration only

---

## 🎯 Phase-Specific Notes

### Phase 1: Structure Base
- Create minimal classes (Tool, ToolRegistry)
- Focus on immutability
- Write unit tests immediately

### Phase 2: Discovery
- Keep discoverers independent
- Support multiple discovery strategies
- Don't couple to Laravel cache (optional)

### Phase 3: ServiceProvider
- Auto-register via composer.json
- Load routes/views in boot
- Execute discovery in boot

### Phase 4: Integration
- Use symlink in motor-credito
- Don't modify motor-credito core files
- Keep dependency minimal

### Phases 5-10
- Follow implementation order from PLANO.md
- Each phase has specific goals
- Mark completed in phase checklist

---

## 🛠️ Development Setup

### Initial Setup

```bash
# Navigate to library
cd /srv/http/3RN/laravel-admin-tools

# Install dependencies
composer install

# Verify structure
ls -la src/ config/ routes/ tests/

# Verify motor-credito symlink
ls -la ../motor-credito.local/src/vendor/grupo3rn/admin-tools-library/
```

### Daily Development

```bash
# Start with clean state
composer install

# Before coding
git status
git pull origin main

# After changes
./vendor/bin/phpunit
php artisan admin-tools:discover  # in motor-credito

# Commit
git add .
git commit -m "feat: description"
git push origin feat/branch-name
```

---

## 📚 Key References

- **Plano**: [docs/PLANO.md](docs/PLANO.md) - Full roadmap
- **Arquitetura**: [docs/ARQUITETURA.md](docs/ARQUITETURA.md) - Design & flow
- **API**: [docs/API.md](docs/API.md) - Class reference
- **Dev**: [docs/DESENVOLVIMENTO.md](docs/DESENVOLVIMENTO.md) - Local setup

---

## ❌ Anti-Patterns (Avoid)

```php
// ❌ Service locator (too flexible)
$tool = app('tool-service')->getTool('id');

// ✅ Explicit dependency
$registry = app(ToolRegistry::class);
$tool = $registry->get('id');

// ❌ Global state
static $registry = [];
$registry['id'] = $tool;

// ✅ Singleton via container
app()->singleton(ToolRegistry::class, fn() => new ToolRegistry());

// ❌ Magic methods
public function __get($name) { }
public function __call($method) { }

// ✅ Explicit interfaces
interface ToolProvider { }
public function registerTools(ToolRegistry $registry) { }

// ❌ Hardcoded paths
require_once __DIR__ . '/../../../config.php';

// ✅ Config service
config('admin-tools.cache.ttl')
```

---

## 🎓 Learning Path

1. **Understand Design**: Read [docs/ARQUITETURA.md](docs/ARQUITETURA.md)
2. **See Examples**: Check existing tests
3. **Start Small**: Phase 1 before Phase 2
4. **Test First**: Write test, then code
5. **Integrate Often**: Test in motor-credito frequently

---

## 📞 When Stuck

1. **Check docs first**: `docs/` directory
2. **Look at tests**: `tests/` show working examples
3. **Reference API**: [docs/API.md](docs/API.md)
4. **Review architecture**: [docs/ARQUITETURA.md](docs/ARQUITETURA.md)
5. **Check phase goals**: [docs/PLANO.md](docs/PLANO.md)

---

**Status**: Ready for implementation. Begin with Phase 1 in `docs/PLANO.md`.
