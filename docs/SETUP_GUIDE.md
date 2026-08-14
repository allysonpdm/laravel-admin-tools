# Guia Completo de Setup - Admin Tools

Este guia explica como configurar a biblioteca Admin Tools em um projeto Laravel do zero.

## Pré-requisitos

- Laravel 11+ (usa bootstrap configuration)
- PHP 8.1+
- Autenticação configurada (User model com campo `is_admin`)

## Instalação Passo-a-Passo

### 1. Instalar a Biblioteca

```bash
composer require seu-vendor/laravel-admin-tools
```

### 2. Registrar o Service Provider

Edit `bootstrap/providers.php`:

```php
<?php

use AdminToolsLibrary\Providers\AdminToolsServiceProvider;

return [
    AppServiceProvider::class,
    AdminToolsServiceProvider::class, // Adicione esta linha
];
```

### 3. Configurar Autenticação (Necessário)

A biblioteca requer um sistema de autenticação com `is_admin`:

#### 3a. Criar/Atualizar User Model

```php
// app/Models/User.php
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'email', 'password', 'is_admin'])]
class User extends Authenticatable
{
    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
        ];
    }
}
```

#### 3b. Criar Rota de Login

```php
// routes/web.php
use Illuminate\Support\Facades\Auth;

Route::middleware('guest')->group(function () {
    Route::get('login', function () {
        return view('auth.login');
    })->name('login');

    Route::post('login', function () {
        $credentials = request()->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            request()->session()->regenerate();
            return redirect()->intended('/tools');
        }

        return back()->withErrors(['email' => 'Invalid credentials']);
    });
});

Route::post('logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->middleware('auth')->name('logout');
```

#### 3c. Criar View de Login

```blade
<!-- resources/views/auth/login.blade.php -->
@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Login</div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}">
                        @csrf
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Login</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
```

#### 3d. Criar Layout Base

```blade
<!-- resources/views/layouts/app.blade.php -->
<!DOCTYPE html>
<html>
<head>
    <title>@yield('title', 'App')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="/">Admin</a>
            @if (Auth::check())
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button class="btn btn-outline-light btn-sm">Logout</button>
                </form>
            @endif
        </div>
    </nav>

    <main class="container py-4">
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
```

### 4. Adicionar Campo ao Banco de Dados

```php
// database/migrations/XXXX_add_is_admin_to_users_table.php
Schema::table('users', function (Blueprint $table) {
    $table->boolean('is_admin')->default(false)->after('password');
});
```

### 5. Instalar Ferramentas Opcionais

```bash
# Telescope - monitorar requests
composer require laravel/telescope
php artisan telescope:install

# Log Viewer - ver logs
composer require spatie/laravel-log-viewer
php artisan vendor:publish --provider="Spatie\LaravelLogViewer\LaravelLogViewerServiceProvider"
```

### 6. Acessar o Painel

1. Criar usuário admin:
```php
php artisan tinker
User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => Hash::make('password'), 'is_admin' => true]);
```

2. Acessar `/tools` após login

## Troubleshooting

### Tools não aparecem no painel
- Verifique se Telescope/Log-viewer estão instalados
- Confirme que os ToolProviders estão sendo descobertos
- Execute: `php artisan admin-tools:discover`

### Erro "Route [login] not defined"
- Adicione as rotas de autenticação em `routes/web.php`
- Crie as views de auth

### Middleware error
- Middleware são registrados automaticamente pelo AdminToolsServiceProvider
- Se falhar, registre manualmente em `bootstrap/app.php`:
```php
$middleware->alias([
    'tools.debug-only' => \AdminToolsLibrary\Http\Middleware\DebugOnlyMiddleware::class,
    'only-admin' => \AdminToolsLibrary\Http\Middleware\OnlyAdminMiddleware::class,
]);
```

## Estrutura Final

```
app/
├── Models/
│   └── User.php (com is_admin)
routes/
├── web.php (com login/logout)
bootstrap/
├── providers.php (com AdminToolsServiceProvider)
├── app.php
resources/
└── views/
    ├── layouts/
    │   └── app.blade.php
    └── auth/
        └── login.blade.php
database/
└── migrations/
    └── add_is_admin_to_users_table.php
```

## Next Steps

- Publique assets: `php artisan vendor:publish --provider="AdminToolsLibrary\\Providers\\AdminToolsServiceProvider"`
- Configure tools adicionais em `config/admin-tools.php`
- Criar seus próprios ToolProviders customizados
