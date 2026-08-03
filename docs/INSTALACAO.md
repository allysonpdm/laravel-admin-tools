# 📥 Guia de Instalação - Admin Tools Library

## Cenários Suportados

1. [Motor de Crédito](#motor-de-crédito) (Desenvolvimento com Symlink)
2. [Outro Projeto 3RN](#outro-projeto-3rn) (Via GitHub/Packagist)
3. [Desenvolvimento da Lib](#desenvolvimento-da-lib) (Local)

---

## Motor de Crédito

### Pré-requisitos
- [ ] PHP 8.5+
- [ ] Laravel 13+
- [ ] Composer instalado
- [ ] Motor de Crédito em `/srv/http/3RN/motor-credito.local/src`
- [ ] Library em `/srv/http/3RN/laravel-admin-tools`

### Passo 1: Adicionar Repository ao Composer

**Arquivo**: `src/composer.json`

Adicione na seção `repositories`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../laravel-admin-tools",
            "options": {
                "symlink": true
            }
        }
    ]
}
```

**Localização completa** em composer.json:
```json
{
    "name": "grupo3rn/motor-credito",
    "type": "project",
    "repositories": [
        {
            "type": "path",
            "url": "../laravel-admin-tools",
            "options": {
                "symlink": true
            }
        }
    ],
    "require": { ... }
}
```

**O que faz:**
- `"type": "path"` - Procura repositório localmente
- `"url": "../laravel-admin-tools"` - Caminho relativo
- `"symlink": true` - Cria link simbólico (dev rápido)

---

### Passo 2: Instalar via Composer

```bash
cd /srv/http/3RN/motor-credito.local/src
composer require grupo3rn/admin-tools-library:^1.0
```

**Esperado**:
```
Using version ^1.0 for grupo3rn/admin-tools-library
./composer.json has been updated
Loading composer repositories with package information
Updating dependencies
...
Writing lock file
Generating autoload files
```

**O que Composer faz:**
1. ✅ Lê `../laravel-admin-tools/composer.json`
2. ✅ Encontra `Grupo3RN\AdminToolsLibrary` namespace
3. ✅ Cria **symlink** em `src/vendor/grupo3rn/admin-tools-library/` → `../../laravel-admin-tools/`
4. ✅ Auto-registra `AdminToolsServiceProvider` (via `extra.laravel.providers`)
5. ✅ Executa `composer dump-autoload`

**Verificar**:
```bash
# Ver symlink criado
ls -la src/vendor/grupo3rn/admin-tools-library/
# Deve mostrar: ... -> ../../laravel-admin-tools

# Verificar provider registrado
php artisan provider:list | grep AdminToolsLibrary
```

---

### Passo 3: Publicar Assets (Opcional)

Copiar configuração e views para seu projeto (editáveis):

```bash
php artisan vendor:publish --provider="Grupo3RN\AdminToolsLibrary\Providers\AdminToolsServiceProvider"
```

**Publica**:
```
Publishing complete.
Published files:
  - config/admin-tools.php
  - resources/views/vendor/admin-tools/
```

**O que aparece**:
```
src/config/admin-tools.php                      # Configuração
src/resources/views/vendor/admin-tools/         # Views opcionais
  ├── tools/index.blade.php
  └── partials/toolbar.blade.php
```

**Nota**: Você pode editar estes arquivos. A lib mantém seus padrões internos.

---

### Passo 4: Criar Tool Provider (Suas Ferramentas)

Criar `src/app/Providers/AdminToolsBootstrapProvider.php`:

```php
<?php

namespace App\Providers;

use Grupo3RN\AdminToolsLibrary\Registry\Tool;
use Grupo3RN\AdminToolsLibrary\Contracts\ToolProvider;
use Grupo3RN\AdminToolsLibrary\Registry\ToolRegistry;

class AdminToolsBootstrapProvider implements ToolProvider
{
    /**
     * Retorna as ferramentas que este provider registra
     */
    public function tools(): array
    {
        return [
            Tool::make([
                'id' => 'telescope',
                'name' => 'Telescope',
                'description' => '🔭 Monitore requisições, queries, eventos em tempo real',
                'icon' => '🔭',
                'url' => '/telescope',
                'enabled' => true,
                'package' => 'laravel/telescope',
            ]),
            Tool::make([
                'id' => 'logs',
                'name' => 'Logs',
                'description' => '📋 Visualize e analise todos os logs da aplicação',
                'icon' => '📋',
                'url' => '/api/logs',
                'enabled' => true,
                'package' => 'opcodesio/log-viewer',
            ]),
            Tool::make([
                'id' => 'api-docs',
                'name' => 'Documentação API',
                'description' => '📚 Explore a documentação interativa com todos os endpoints',
                'icon' => '📚',
                'url' => '/docs/api',
                'enabled' => true,
                'package' => 'dedoc/scramble',
            ]),
        ];
    }

    /**
     * Registra as ferramentas no registry
     */
    public function registerTools(ToolRegistry $registry): void
    {
        foreach ($this->tools() as $tool) {
            $registry->register($tool);
        }
    }
}
```

**Propriedades de Tool**:
- `id` (string) - Identificador único
- `name` (string) - Nome exibido
- `description` (string) - Descrição curta
- `icon` (string) - Emoji ou ícone
- `url` (string) - Rota para acessar
- `enabled` (bool) - Se deve aparecer (opcional, default true)
- `package` (string) - Package que fornece (opcional)
- `metadata` (array) - Dados customizados (opcional)

---

### Passo 5: Registrar Provider na Configuração

Se publicou assets (passo 3), editar `src/config/admin-tools.php`:

```php
return [
    'auto_discovery' => [
        'enabled' => env('ADMIN_TOOLS_AUTO_DISCOVERY', true),
        'packages' => env('ADMIN_TOOLS_AUTO_DISCOVER_PACKAGES', true),
    ],

    'middleware' => [
        'debug_only' => true,
        'auth_required' => true,
        'admin_only' => true,
    ],

    'cache' => [
        'enabled' => env('ADMIN_TOOLS_CACHE', false),
        'ttl' => 3600,
    ],

    // ← ADICIONE AQUI
    'tools' => [
        App\Providers\AdminToolsBootstrapProvider::class,
    ],
];
```

**Se não publicou**, a lib usa defaults e você AINDA PODE registrar via código:

```php
// Em um service provider próprio
public function boot()
{
    app('admin-tools-registry')->register(
        Tool::make([...])
    );
}
```

---

### Passo 6: Testar a Instalação

#### 6a. Verificar Discovery

```bash
php artisan admin-tools:discover
```

**Esperado**:
```
Discovering admin tools...

+--------+-----------------------+---------------------+----------+
| ID     | Name                  | Package             | Enabled  |
+--------+-----------------------+---------------------+----------+
| telesc | Telescope             | laravel/telescope   | Yes      |
| logs   | Logs                  | opcodesio/log-vwer  | Yes      |
| api    | Documentação API      | dedoc/scramble      | Yes      |
+--------+-----------------------+---------------------+----------+
Found 3 tools
```

#### 6b. Verificar Rotas

```bash
php artisan route:list | grep tools
```

**Esperado**:
```
GET    | tools             | tools.index         | web
       |                   |                     | tools.debug-only,auth
GET    | tools/login       | tools.login         | web
       |                   |                     | tools.debug-only
POST   | tools/login       | tools.login         | web
       |                   |                     | tools.debug-only
POST   | tools/logout      | tools.logout        | web
       |                   |                     | auth,tools.debug-only
GET    | /api/v1/telescope |                     | api
       |                   |                     | auth:sanctum,...,tools.debug-only
```

#### 6c. Acessar Painel

```bash
# Inicie o servidor
php artisan serve

# Acesse no navegador
http://motor-credito.local/tools
```

**Esperado**:
1. Redireciona para `/tools/login` (não autenticado)
2. Faz login com credenciais admin
3. Vê painel com 3 cards (Telescope, Logs, Docs)
4. Clica em cada card → acessa ferramenta

#### 6d. Testar APP_DEBUG=false

```bash
# No .env
APP_DEBUG=false

# Acessar
http://motor-credito.local/tools
# Esperado: 403 Forbidden
```

---

## Outro Projeto 3RN

Para instalar em um projeto **diferente** (não motor-credito):

### Opção A: Via GitHub (Recomendado para Múltiplos Projetos)

#### Passo 1: Publicar Library no GitHub

```bash
cd /srv/http/3RN/laravel-admin-tools

# Inicializar git se não tiver
git init

# Adicionar e commitar
git add .
git commit -m "Initial commit: Admin Tools Library v1.0"

# Criar repositório em github.com/grupo3rn/laravel-admin-tools
# Fazer push
git remote add origin git@github.com:grupo3rn/laravel-admin-tools.git
git branch -M main
git push -u origin main
```

#### Passo 2: No Novo Projeto, composer.json

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "git@github.com:grupo3rn/laravel-admin-tools.git"
        }
    ],
    "require": {
        "grupo3rn/admin-tools-library": "^1.0"
    }
}
```

#### Passo 3: Instalar

```bash
composer install
```

**Diferenças de Motor de Crédito:**
- ❌ Não usa symlink (cópia real)
- ✅ Atualiza com `composer update grupo3rn/admin-tools-library`
- ✅ Versionamento via tags: `git tag v1.0.0`

---

### Opção B: Via Packagist (Público)

Se publicar publicamente:

1. Ir para https://packagist.org
2. Conectar repositório GitHub
3. Em qualquer projeto:
   ```bash
   composer require grupo3rn/admin-tools-library
   ```

**Não requer `repositories` no composer.json**

---

## Desenvolvimento da Lib

Para editar `/srv/http/3RN/laravel-admin-tools`:

### Estrutura Local

```
/srv/http/3RN/
├── motor-credito.local/
│   └── src/vendor/grupo3rn/admin-tools-library/ → ../../laravel-admin-tools
│
└── laravel-admin-tools/
    ├── src/
    ├── config/
    ├── routes/
    ├── resources/views/
    ├── tests/
    ├── docs/
    ├── composer.json
    └── .git (repo separado)
```

### Fluxo de Desenvolvimento

#### 1. Editar Código

```bash
vim /srv/http/3RN/laravel-admin-tools/src/Registry/Tool.php
```

#### 2. Symlink Atualiza Imediatamente

```bash
# Mudança salva
# Symlink em motor-credito aponta para nova versão
# Sem rodar composer update!
```

#### 3. Testar na Lib (Local)

```bash
cd /srv/http/3RN/laravel-admin-tools
phpunit
# ou: composer test
```

#### 4. Testar em Motor de Crédito

```bash
cd /srv/http/3RN/motor-credito.local/src
php artisan admin-tools:discover
php artisan serve
```

#### 5. Commitar Mudanças

**Dois repositórios diferentes**:

```bash
# Commit da lib
cd /srv/http/3RN/laravel-admin-tools
git add .
git commit -m "Add PackageDiscoverer"
git push origin main

# Commit do motor (se necessário atualizar referência)
cd /srv/http/3RN/motor-credito.local/src
git add .
git commit -m "Update admin-tools-library dependency"
git push origin main
```

---

## ⚠️ Troubleshooting

### "Provider not found: AdminToolsLibrary"

```bash
composer dump-autoload
php artisan cache:clear
```

### "Route not found" para /tools

```bash
# Verificar rotas
php artisan route:list | grep tools

# Limpar cache
php artisan cache:clear
php artisan route:cache --force
```

### APP_DEBUG=true mas ainda recebe 403

```bash
# Verificar .env
grep APP_DEBUG .env

# Deve ser true, não "true" string
echo "APP_DEBUG=true" >> .env
php artisan config:cache
```

### Symlink não funciona (Windows)

```json
{
    "repositories": [{
        "type": "path",
        "url": "../laravel-admin-tools",
        "options": {"symlink": false}
    }]
}
```

Depois:
```bash
composer update grupo3rn/admin-tools-library
# Precisa rodar para cada mudança
```

### Tools não aparecem no painel

```bash
# Verificar discovery
php artisan admin-tools:discover

# Se vazio, verificar:
# 1. config/admin-tools.php 'tools' array
# 2. AdminToolsBootstrapProvider::class está lá
# 3. Arquivo existe em app/Providers/
```

---

## 📋 Checklist Pós-Instalação

- [ ] Repository adicionado em composer.json
- [ ] `composer require grupo3rn/admin-tools-library` executado
- [ ] Symlink criado em vendor/
- [ ] `php artisan vendor:publish` (opcional)
- [ ] AdminToolsBootstrapProvider criado
- [ ] config/admin-tools.php registra provider
- [ ] `php artisan admin-tools:discover` lista tools
- [ ] `php artisan route:list | grep tools` mostra rotas
- [ ] Acessar /tools (autentica e vê painel)
- [ ] Testar APP_DEBUG=false (recebe 403)
- [ ] Testes rodando: `phpunit` ou `php artisan test`

---

## 🎯 Próximas Etapas

1. ✅ Instalação completa
2. ⏭️ Criar Tool Providers customizados (se necessário)
3. ⏭️ Publicar config (se customizar)
4. ⏭️ Customizar views (se necessário)
5. ⏭️ Deploy em produção

---

## 📞 Suporte

- **Dúvidas**: Ver [ARQUITETURA.md](ARQUITETURA.md)
- **API**: Ver [API.md](API.md)
- **Desenvolvimento**: Ver [DESENVOLVIMENTO.md](DESENVOLVIMENTO.md)
