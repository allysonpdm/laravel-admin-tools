# 🛠️ Guia de Desenvolvimento - Admin Tools Library

**Objetivo**: Documentar como desenvolver e contribuir para a Admin Tools Library

---

## 🚀 Setup Local

### Pré-requisitos

- PHP 8.5+
- Composer
- Git
- Docker (opcional, para testes)

### Clonar Repositório

```bash
cd /srv/http/3RN
git clone git@github.com:grupo3rn/laravel-admin-tools.git
cd laravel-admin-tools
```

### Instalar Dependências

```bash
# Dependências do package
composer install

# Dependências de desenvolvimento
composer require --dev \
    phpunit/phpunit:^12.0 \
    orchestra/testbench:^9.0
```

### Verificar Instalação

```bash
# Verificar estrutura
ls -la
# Deve ter: src/, config/, resources/, routes/, tests/, docs/

# Verificar composer.json
cat composer.json

# Verificar autoload
composer dump-autoload
```

---

## 📁 Estrutura de Desenvolvimento

### Durante Desenvolvimento

A lib é instalada em **motor-credito** via symlink:

```
/srv/http/3RN/
├── laravel-admin-tools/           ← Você edita aqui
│   ├── src/Registry/
│   ├── src/Discovery/
│   ├── src/Providers/
│   ├── tests/
│   ├── composer.json
│   └── .git
│
└── motor-credito.local/
    └── src/vendor/
        └── grupo3rn/admin-tools-library/  ← symlink para laravel-admin-tools
```

### Fluxo de Trabalho Típico

```
1. Edita laravel-admin-tools/src/...
2. Symlink atualiza vendor/ em motor-credito
3. Testes rodam localmente
4. Testa em motor-credito
5. Commit da lib
```

---

## 🧪 Testes

### Estrutura de Testes

```
tests/
├── Unit/
│   ├── Registry/
│   │   ├── ToolTest.php           # Test Tool value object
│   │   ├── ToolRegistryTest.php   # Test registry CRUD
│   │   └── ToolCollectionTest.php # Test collection filters
│   │
│   └── Discovery/
│       ├── ConfigDiscovererTest.php
│       └── PackageDiscovererTest.php
│
└── Feature/
    ├── ToolsViewTest.php           # Test view rendering
    ├── ToolsMiddlewareTest.php     # Test middleware
    └── AutoDiscoveryTest.php       # Test full discovery flow
```

### Rodar Testes

```bash
# Todos os testes
./vendor/bin/phpunit

# Apenas unit tests
./vendor/bin/phpunit tests/Unit

# Apenas feature tests
./vendor/bin/phpunit tests/Feature

# Teste específico
./vendor/bin/phpunit tests/Unit/Registry/ToolTest.php

# Com verbose
./vendor/bin/phpunit -v

# Com coverage
./vendor/bin/phpunit --coverage-html=coverage/
```

### Configuração de Testes

**Arquivo**: `phpunit.xml`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="tests/bootstrap.php" colors="true">
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>

    <coverage processUncoveredFiles="true">
        <include>
            <directory suffix=".php">src</directory>
        </include>
    </coverage>
</phpunit>
```

### Exemplo de Teste Unit

```php
<?php

namespace Grupo3RN\AdminToolsLibrary\Tests\Unit\Registry;

use PHPUnit\Framework\TestCase;
use Grupo3RN\AdminToolsLibrary\Registry\Tool;

class ToolTest extends TestCase
{
    public function test_create_tool_with_make()
    {
        $tool = Tool::make([
            'id' => 'telescope',
            'name' => 'Telescope',
            'icon' => '🔭',
            'url' => '/telescope',
        ]);

        $this->assertEquals('telescope', $tool->id);
        $this->assertEquals('Telescope', $tool->name);
        $this->assertTrue($tool->isEnabled()); // default
    }

    public function test_tool_is_immutable()
    {
        $tool = Tool::make(['id' => 'test', ...]);
        
        // Não pode mudar
        $this->expectException(\Error::class);
        $tool->id = 'other';
    }
}
```

### Exemplo de Teste Feature

```php
<?php

namespace Grupo3RN\AdminToolsLibrary\Tests\Feature;

use Orchestra\Testbench\TestCase;
use Grupo3RN\AdminToolsLibrary\Providers\AdminToolsServiceProvider;
use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

class ToolsViewTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return [AdminToolsServiceProvider::class];
    }

    public function test_tools_view_displays_registered_tools()
    {
        $registry = app(ToolRegistry::class);
        $registry->register(Tool::make([
            'id' => 'test-tool',
            'name' => 'Test Tool',
            'icon' => '🧪',
            'url' => '/test',
        ]));

        // Simular authenticated user
        $response = $this->actingAsAdmin()->get('/tools');
        
        $response->assertStatus(200);
        $response->assertSee('Test Tool');
    }

    public function test_middleware_blocks_non_debug()
    {
        config(['app.debug' => false]);
        
        $response = $this->get('/tools');
        $response->assertStatus(403);
    }
}
```

---

## 📝 Padrões de Código

### Nomenclatura

```php
// Classes concretas: PascalCase
class ToolRegistry { }
class ToolCollection { }

// Interfaces: PascalCase
interface ToolProvider { }

// Métodos: camelCase
public function registerTools() { }

// Propriedades: camelCase (readonly)
public readonly string $id;

// Constantes: SCREAMING_SNAKE_CASE
const DEFAULT_CACHE_TTL = 3600;
```

### Type Hints

Sempre use type hints:

```php
// ✅ Bom
public function register(Tool $tool): void { }

// ❌ Ruim
public function register($tool) { }
```

### Docblocks

Para métodos públicos e interfaces:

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
    // ...
}
```

### Imports

Use imports de namespace:

```php
<?php

namespace Grupo3RN\AdminToolsLibrary\Registry;

use Illuminate\Support\Collection;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;

class ToolRegistry { }
```

---

## 🎯 Adicionar Nova Funcionalidade

### Processo

1. **Criar branch feature**
   ```bash
   git checkout -b feat/minha-feature
   ```

2. **Implementar função**
   ```bash
   # Editar arquivo(s)
   vim src/...
   ```

3. **Escrever testes**
   ```bash
   # Criar teste
   vim tests/Unit/...
   ```

4. **Rodar testes**
   ```bash
   ./vendor/bin/phpunit
   ```

5. **Testar em motor-credito**
   ```bash
   cd ../motor-credito.local/src
   php artisan admin-tools:discover
   php artisan serve
   ```

6. **Commitar**
   ```bash
   cd ../../laravel-admin-tools
   git add .
   git commit -m "feat: descrição da feature"
   ```

7. **Push e PR**
   ```bash
   git push origin feat/minha-feature
   # Criar Pull Request no GitHub
   ```

---

## 🐛 Correção de Bug

### Processo

1. **Reproduzir bug**
   ```php
   // Adicionar teste que falha
   public function test_bug_scenario()
   {
       // Código que demonstra o bug
       $this->fail('Bug encontrado!');
   }
   ```

2. **Criar branch fix**
   ```bash
   git checkout -b fix/nome-do-bug
   ```

3. **Corrigir código**
   ```bash
   # Editar arquivo
   vim src/...
   ```

4. **Verificar teste passa**
   ```bash
   ./vendor/bin/phpunit tests/...
   ```

5. **Commitar**
   ```bash
   git commit -m "fix: descrição do bug"
   ```

---

## 📦 Versionamento

### Semantic Versioning

```
MAJOR.MINOR.PATCH
1.0.0

MAJOR: Breaking changes
MINOR: New features (backward compatible)
PATCH: Bug fixes
```

### Tags

```bash
# Criar tag
git tag v1.0.0

# Push tag
git push origin v1.0.0

# Ver tags
git tag -l
```

---

## 🔄 CI/CD (GitHub Actions)

**Arquivo**: `.github/workflows/tests.yml`

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        php-version: ['8.5', '8.6']

    steps:
      - uses: actions/checkout@v3
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php-version }}
      - name: Install composer
        run: composer install
      - name: Run tests
        run: ./vendor/bin/phpunit
```

---

## 📊 Cobertura de Código

### Gerar Coverage

```bash
# HTML report
./vendor/bin/phpunit --coverage-html=coverage/

# Abrir
open coverage/index.html
```

### Manter 80%+

Regra: Nunca deixe cobertura cair abaixo de 80%.

```bash
# Ver cobertura atual
./vendor/bin/phpunit --coverage-text
```

---

## 🔍 Code Quality

### Code Sniffer (PSR-12)

```bash
# Instalar
composer require --dev squizlabs/php_codesniffer

# Verificar
./vendor/bin/phpcs src/ --standard=PSR12

# Corrigir automaticamente
./vendor/bin/phpcbf src/ --standard=PSR12
```

### PHPStan (Static Analysis)

```bash
# Instalar
composer require --dev phpstan/phpstan

# Verificar
./vendor/bin/phpstan analyse src/

# Com config: phpstan.neon
level: 5
paths:
  - src/
```

---

## 🚀 Workflow Completo

### Dia a dia

```bash
# 1. Novo branch
git checkout -b feat/nova-coisa

# 2. Editar código
vim src/Registry/Tool.php

# 3. Editar testes
vim tests/Unit/Registry/ToolTest.php

# 4. Rodar testes localmente
./vendor/bin/phpunit

# 5. Testar em motor-credito
cd ../motor-credito.local/src && php artisan serve

# 6. Voltar e commitar
cd ../../laravel-admin-tools
git add .
git commit -m "feat: descrição"

# 7. Push
git push origin feat/nova-coisa

# 8. Abrir PR no GitHub
# Esperar review e merge
```

### Antes de Mergear

- ✅ Todos testes passando
- ✅ Coverage >= 80%
- ✅ Code review aprovado
- ✅ Sem conflicts
- ✅ Testado em motor-credito

---

## 📞 Comandos Úteis

```bash
# Ver status
git status

# Ver commits não sincronizados
git log origin/main..HEAD

# Limpar branches locais
git branch -d feat/finalizada

# Rebase com main
git rebase main

# Squash commits
git rebase -i HEAD~3
```

---

## 🎓 Aprendizado

### Arquivos para Ler Primeiro

1. [ARQUITETURA.md](ARQUITETURA.md) - Entender design
2. `src/Registry/Tool.php` - Começar simples
3. `src/Registry/ToolRegistry.php` - Core
4. `tests/Unit/Registry/ToolTest.php` - Ver como testar

### Conceitos Importantes

- **Service Provider**: Como Laravel carrega pacotes
- **Registry Pattern**: Armazenar tudo em um lugar
- **Interface Segregation**: Contratos mínimos
- **Value Objects**: Imutabilidade
- **Collections**: Filtrar dados facilmente

---

## 🆘 Problemas Comuns

### Symlink não funciona

```bash
# Verificar
ls -la ../motor-credito.local/src/vendor/grupo3rn/admin-tools-library

# Se não for symlink, remover e reinstalar
composer install
```

### Testes falhando aleatoriamente

```bash
# Limpar cache
./vendor/bin/phpunit --no-cache-directory
```

### Mudanças não aparecem em motor-credito

```bash
# Dump autoload
composer dump-autoload

# Cache clear
php artisan cache:clear
```

---

## 📚 Recursos

- [Laravel docs](https://laravel.com/docs/13.x)
- [PHPUnit docs](https://phpunit.de/documentation.html)
- [Orchestra Testbench](https://github.com/orchestral/testbench)
- [PSR-12 Standard](https://www.php-fig.org/psr/psr-12/)

---

**Próximas Etapas**: Leia [ARQUITETURA.md](ARQUITETURA.md) para entender o design da lib.
