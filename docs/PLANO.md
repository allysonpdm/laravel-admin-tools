# 📋 Plano de Implementação - Admin Tools Library

**Data**: Agosto 2026  
**Versão**: 1.0  
**Autor**: Allyson Pereira da Mata  
**Duração Estimada**: 12 horas (3 semanas)

---

## 🎯 Objetivo

Criar um pacote Laravel reutilizável que fornece um painel administrativo com ferramentas (Telescope, Log Viewer, Documentação API) que se **auto-registram** quando instaladas, eliminando a necessidade de hardcoding e permitindo reutilização em múltiplos projetos do Grupo 3RN.

## 📊 Cenário Atual

### Motor de Crédito (Status Quo)
- ✅ Painel de tools em `/tools`
- ✅ Tools hardcoded em view: Telescope, Logs, Docs API
- ✅ Middleware de segurança: `tools.debug-only` (recém implementado)
- ❌ Não é reutilizável (acoplado ao projeto)
- ❌ Difícil de manter
- ❌ Duplicação de código em novos projetos

### Visão Futura
- ✅ Package reutilizável em `/packages/admin-tools-library`
- ✅ Auto-discovery de ferramentas
- ✅ Sem hardcoding
- ✅ Extensível via ToolProvider
- ✅ Usável em qualquer projeto Laravel 13+
- ✅ Publicável no Packagist

---

## 🏗️ Arquitetura Proposta

### Componentes Principais

```
┌─────────────────────────────────────────┐
│      ToolRegistry (Container)           │
│  Armazena e gerencia ferramentas       │
└──────────────┬──────────────────────────┘
               ↑
               │
       ┌───────┴──────────┐
       │                  │
┌──────────────┐  ┌────────────────┐
│ ConfigDisco  │  │ PackageDisco   │
│ (config/)    │  │ (interface)    │
└──────────────┘  └────────────────┘
       ↑                  ↑
       │                  │
  Lê arquivo        Encontra
  config            ToolProviders
```

### Fluxo de Execução

```
1. ServiceProvider boot()
   ↓
2. ConfigDiscoverer::discover()
   └─ Lê config/admin-tools.php
   └─ Registra Tool Providers
   ↓
3. PackageDiscoverer::discover()
   └─ Encontra classes ToolProvider instaladas
   └─ Registra suas ferramentas
   ↓
4. ToolRegistry->all()
   └─ Retorna todas tools registradas
   ↓
5. View renderiza dinamicamente
   └─ Sem hardcoding!
```

---

## 📋 10 Fases de Implementação

### Fase 1: Estrutura Base (1h)
**Objetivo**: Criar skeleton do package

**Tarefas**:
- [ ] Criar `/packages/admin-tools-library/` com estrutura de diretórios
- [ ] Criar `composer.json` da lib
- [ ] Implementar `Tool` (value object)
- [ ] Implementar `ToolRegistry` (container)
- [ ] Implementar `ToolCollection` (collection com filtros)

**Dependências**: Nenhuma  
**Critério de Sucesso**: Registry pode registrar e retornar tools

---

### Fase 2: Mecanismo de Discovery (1,5h)
**Objetivo**: Descobrir tools de múltiplas fontes

**Tarefas**:
- [ ] Criar interface `ToolProvider`
- [ ] Implementar `ConfigDiscoverer` (lê config/admin-tools.php)
- [ ] Implementar `PackageDiscoverer` (encontra ToolProvider)
- [ ] Implementar `ManifestDiscoverer` (cache)
- [ ] Testes unitários para cada discoverer

**Dependências**: Fase 1  
**Critério de Sucesso**: Discoverers retornam arrays de Tool

---

### Fase 3: ServiceProvider & Auto-Discovery (1h)
**Objetivo**: Integrar discovery no lifecycle do Laravel

**Tarefas**:
- [ ] Criar `AdminToolsServiceProvider`
- [ ] Auto-registrar em `extra.laravel.providers` (composer.json)
- [ ] Carregar rotas em boot()
- [ ] Carregar views em boot()
- [ ] Executar discovery e popular registry

**Dependências**: Fase 2  
**Critério de Sucesso**: ServiceProvider auto-registrado e discovery executado

---

### Fase 4: Integração com Motor de Crédito (1h)
**Objetivo**: Conectar package ao projeto principal

**Tarefas**:
- [ ] Adicionar repository `path` em `src/composer.json`
- [ ] Executar `composer require grupo3rn/admin-tools-library`
- [ ] Verificar que ServiceProvider foi auto-registrado
- [ ] Verificar que rotas foram carregadas
- [ ] Verificar que views foram carregadas

**Dependências**: Fase 3  
**Critério de Sucesso**: Package instalado e integrado com symlink

---

### Fase 5: Migrar Tools Existentes (1h)
**Objetivo**: Converter tools hardcoded para ToolProviders

**Tarefas**:
- [ ] Criar `AdminToolsBootstrapProvider` em `src/app/Providers/`
- [ ] Registrar Telescope tool
- [ ] Registrar Logs tool
- [ ] Registrar API Docs tool
- [ ] Remover view antiga hardcoded

**Dependências**: Fase 4  
**Critério de Sucesso**: Tools aparecem no painel via provider

---

### Fase 6: Package-Ready Providers (1h)
**Objetivo**: Exemplos de como third-party packages se registram

**Tarefas**:
- [ ] Criar `TelescopeToolProvider` (exemplo)
- [ ] Criar `LogViewerToolProvider` (exemplo)
- [ ] Criar `ApiDocsToolProvider` (exemplo)
- [ ] Documentar padrão de implementação

**Dependências**: Fase 5  
**Critério de Sucesso**: Providers implementam ToolProvider corretamente

---

### Fase 7: Controllers & Views Dinâmicos (1,5h)
**Objetivo**: Renderizar tools dinamicamente via ToolRegistry

**Tarefas**:
- [ ] Criar `ToolsViewController::index()`
- [ ] Criar `ToolsListController::list()` (API)
- [ ] Migrar view hardcoded para dinâmica
- [ ] View itera registry->all()->enabled()
- [ ] Adicionar filtros e sorting

**Dependências**: Fase 4  
**Critério de Sucesso**: View renderiza tools sem hardcoding

---

### Fase 8: Artisan Commands (1h)
**Objetivo**: Ferramentas CLI para gerenciar descoberta

**Tarefas**:
- [ ] Criar `DiscoverToolsCommand`
- [ ] Criar `ListToolsCommand`
- [ ] Registrar commands no ServiceProvider
- [ ] Testar output de discovery

**Dependências**: Fase 1  
**Critério de Sucesso**: Commands listam tools corretamente

---

### Fase 9: Testes Completos (2h)
**Objetivo**: 80%+ cobertura de testes

**Tarefas**:
- [ ] Unit tests: Tool, ToolRegistry, ToolCollection
- [ ] Unit tests: ConfigDiscoverer, PackageDiscoverer
- [ ] Feature tests: Tools view renderiza
- [ ] Feature tests: Auto-discovery funciona
- [ ] Feature tests: Middleware bloqueia corretamente

**Dependências**: Todas as fases anteriores  
**Critério de Sucesso**: 80%+ cobertura, todos testes passando

---

### Fase 10: Documentação (1h)
**Objetivo**: Documentação completa para reuso

**Tarefas**:
- [ ] Escrever README.md principal
- [ ] Escrever INSTALACAO.md (3 cenários)
- [ ] Escrever ARQUITETURA.md
- [ ] Escrever DESENVOLVIMENTO.md
- [ ] Escrever API.md com exemplos
- [ ] Criar exemplos de Tool Providers

**Dependências**: Todas as fases anteriores  
**Critério de Sucesso**: Alguém pode instalar apenas lendo documentação

---

## 🔗 Dependências Entre Fases

```
Fase 1 (Base)
    ↓
Fase 2 (Discovery)  ←→  Fase 8 (Commands)
    ↓
Fase 3 (ServiceProvider)
    ↓
Fase 4 (Integração)  ←→  Fase 7 (Controllers/Views)
    ↓
Fase 5 (Migrar Tools)
    ↓
Fase 6 (Package-Ready)
    ↓
Fase 9 (Testes)
    ↓
Fase 10 (Documentação)
```

---

## 📚 Arquivos Críticos a Implementar

### Essenciais

1. **src/Registry/Tool.php** (50 linhas)
   - Value object imutável
   - Factory method `::make()`
   - Métodos: `isEnabled()`, `toArray()`

2. **src/Registry/ToolRegistry.php** (100 linhas)
   - Singleton container
   - Métodos: `register()`, `all()`, `get()`, `has()`
   - Auto-discovery trigger

3. **src/Contracts/ToolProvider.php** (20 linhas)
   - Interface que packages implementam
   - Dois métodos: `tools()`, `registerTools()`

4. **src/Discovery/ConfigDiscoverer.php** (60 linhas)
   - Lê config/admin-tools.php
   - Retorna ToolCollection

5. **src/Discovery/PackageDiscoverer.php** (80 linhas)
   - Encontra ToolProvider em packages
   - Usa reflection para instanciar

6. **src/Providers/AdminToolsServiceProvider.php** (100 linhas)
   - Carrega rotas, views
   - Executa discovery
   - Registra commands

7. **src/Http/Controllers/ToolsViewController.php** (30 linhas)
   - Retorna view com registry->all()->enabled()

8. **resources/views/tools/index.blade.php** (30 linhas)
   - Loop dinâmico: `@foreach($tools as $tool)`
   - Sem hardcoding

### Secundários

9. **config/admin-tools.php** (30 linhas)
10. **routes/web.php** (15 linhas)
11. **src/Console/Commands/DiscoverToolsCommand.php** (50 linhas)
12. **src/Console/Commands/ListToolsCommand.php** (40 linhas)
13. **tests/** (testes diversos)

---

## 🎯 Decisões Arquiteturais

### 1. Registry Pattern (não Service Locator)
**Decisão**: Usar `ToolRegistry` como singleton container  
**Alternativa**: Distribuir em múltiplos providers  
**Razão**: Ponto único de verdade, facilita middleware, mantém ordem

### 2. Discovery em Boot (não Lazy)
**Decisão**: Discovery executa em ServiceProvider::boot()  
**Alternativa**: Lazy discovery no primeiro acesso  
**Razão**: Garante tudo pronto para middleware/view, testes mais simples

### 3. Package Externo (não Monolito)
**Decisão**: Criar em `/packages/admin-tools-library`  
**Alternativa**: Manter em `/src/app`  
**Razão**: Verdadeira reutilização, pode ser publicado no Packagist

### 4. ToolProvider Interface (Explícito)
**Decisão**: Packages implementam `ToolProvider`  
**Alternativa**: Auto-discovery via reflection  
**Razão**: Explícito é melhor, packages controlam visibilidade

### 5. Middleware em Routes (não em Tool)
**Decisão**: `tools.debug-only` no routing layer  
**Alternativa**: Verificar em cada tool  
**Razão**: Segurança centralizada, roteamento é ponto de entrada

### 6. Symlink para Desenvolvimento
**Decisão**: Usar `"symlink": true` no path repository  
**Alternativa**: Sempre recompor (sem symlink)  
**Razão**: Desenvolvimento mais rápido, testes itérativos

---

## 🧪 Estratégia de Testes

### Cobertura Alvo: 80%

**Unit Tests** (40% dos testes)
- Tool value object (criação, métodos)
- ToolRegistry CRUD (register, get, all, has)
- ToolCollection filtragem (enabled, byPackage)
- ConfigDiscoverer parsing
- PackageDiscoverer finding

**Feature Tests** (40% dos testes)
- Tools view renderiza corretamente
- Auto-discovery encontra todos providers
- Middleware ToolsDebugOnly bloqueia se APP_DEBUG=false
- API endpoint /api/list retorna JSON
- Artisan commands funcionam

**Integration Tests** (20% dos testes)
- Múltiplos providers se registram
- Ordem de discovery respeitada
- Cache funciona em produção
- Sem erros de namespace

---

## 🚀 Timeline Realista

### Semana 1 (3 horas)
- Quinta: Fases 1-3 (setup + discovery)

### Semana 2 (5 horas)
- Segunda: Fase 4 (integração)
- Terça: Fases 5-6 (migração + exemplos)
- Quarta: Fase 7 (controllers/views)
- Quinta: Fase 8 (commands)

### Semana 3 (4 horas)
- Segunda: Fase 9 (testes)
- Terça-Quarta: Fase 10 (documentação)
- Quinta: Review, ajustes finais

---

## ✅ Checklist de Entrega

- [ ] Package criado em `/packages/admin-tools-library`
- [ ] Registry & Discovery 100% funcional
- [ ] ServiceProvider auto-registra tools
- [ ] Motor de Crédito integrado com symlink
- [ ] Tools antigas migradas para Providers
- [ ] Controllers dinâmicos (sem hardcoding)
- [ ] Artisan commands (`discover`, `list`)
- [ ] Testes com 80%+ cobertura
- [ ] Documentação completa (5 arquivos .md)
- [ ] Exemplos de Tool Providers
- [ ] Nenhuma quebra de compatibilidade
- [ ] Zero impacto em performance
- [ ] Segurança mantida (APP_DEBUG=false → 403)
- [ ] README no GitHub pronto
- [ ] Pronto para publicar no Packagist

---

## 📈 Métricas de Sucesso

| Métrica | Alvo |
|---------|------|
| Cobertura de testes | 80%+ |
| Linhas de código | <2000 |
| Dependências externas | 0 |
| Arquivos críticos | 10 |
| Documentação | 5+ .md |
| Tempo de boot (+) | <5ms |
| Reusabilidade | 2+ projetos |

**(+)** Overhead de discovery/registration

---

## 🚨 Vulnerabilidades Críticas & Workarounds (Consumer Side)

**Nota**: A lib v1.0 é funcional, mas alguns detalhes de segurança precisam ser implementados no projeto consumer (motor-credito).

### ⛔ CRÍTICA #1: Middleware "only-admin" Não Existe na Lib

**Problema**: Documentação menciona middleware mas não é criada em src/

**Solução Consumer** (15 min):
```php
// src/app/Http/Middleware/OnlyAdmin.php
class OnlyAdmin {
    public function handle($request, Closure $next) {
        if (!auth()->user()?->isAdmin()) abort(403);
        return $next($request);
    }
}

// bootstrap/app.php - registrar
'only-admin' => OnlyAdmin::class,
```

### ⛔ CRÍTICA #2: Falha Silenciosa em ToolProviders

**Problema**: Se um provider falha, descoberta inteira cai (500 error)

**Solução Consumer** (15 min):
```php
// Em AdminToolsBootstrapProvider::registerTools()
foreach ($this->tools() as $tool) {
    try {
        $registry->register($tool);
    } catch (Throwable $e) {
        Log::warning('Tool registration failed', [
            'tool_id' => $tool->id,
            'error' => $e->getMessage(),
        ]);
    }
}
```

### ⛔ CRÍTICA #3: Sem Validação de Input

**Problema**: IDs vazios, URLs maliciosas, XSS possível

**Solução Consumer** (20 min):
```php
// Validar em AdminToolsBootstrapProvider::tools()
private function validateAndCreate(array $data): Tool {
    if (empty($data['id']) || !preg_match('/^[a-z0-9_-]+$/i', $data['id'])) {
        throw new InvalidArgumentException('Invalid ID');
    }
    if (!filter_var($data['url'], FILTER_VALIDATE_URL)) {
        throw new InvalidArgumentException('Invalid URL');
    }
    if (str_starts_with(strtolower($data['url']), 'javascript:')) {
        throw new InvalidArgumentException('Unsafe URL');
    }
    return Tool::make($data);
}
```

### 📋 Checklist de Segurança Para Motor de Crédito

- [ ] Implementar OnlyAdmin middleware
- [ ] Adicionar try/catch em registerTools()
- [ ] Validar input em ToolsBootstrapProvider
- [ ] Testar com APP_DEBUG=false (deve retornar 403)
- [ ] Testar com usuário não-admin (deve retornar 403)
- [ ] Testar com Tool URL inválida (deve falhar gracefully)

**Tempo Total**: ~45 minutos  
**Impacto**: CRÍTICO para segurança em produção

Ver documento completo: `docs/WORKAROUNDS.md` (será criado)

---

## 🔄 Próximas Etapas

1. ✅ **Planejamento** (COMPLETO)
2. ⏭️ **Fase 1**: Começar estrutura base
3. ⏭️ **Fases 2-10**: Seguir roadmap
4. ⏭️ **Review**: Pull request para aprovação
5. ⏭️ **Publicação**: GitHub + Packagist

---

## 📞 Referências Úteis

- [Laravel Service Providers](https://laravel.com/docs/13.x/providers)
- [Package Development](https://laravel.com/docs/13.x/packages)
- [Middleware](https://laravel.com/docs/13.x/middleware)
- [Auto-loading](https://getcomposer.org/doc/04-schema.md#autoload)

---

**Status**: Planejamento ✓ Pronto para Implementação
