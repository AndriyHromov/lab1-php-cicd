<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Система оплати комунальних послуг')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f5f7fa; }
        .navbar-brand { font-weight: 700; }
        .table th { white-space: nowrap; }
        .entity-card { box-shadow: 0 .5rem 1rem rgba(0,0,0,.08); }
        .relation-list { max-height: 14rem; overflow-y: auto; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('home') }}">Комунальні послуги</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Перемикач навігації">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto flex-wrap">
                    <li class="nav-item"><a class="nav-link" href="{{ route('home') }}">Головна</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('ui.invoices.index') }}">Рахунки</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('ui.accounts.index') }}">Рахунки клієнтів</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('ui.consumers.index') }}">Споживачі</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('ui.meters.index') }}">Лічильники</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('ui.tariffs.index') }}">Тарифи</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('ui.providers.index') }}">Постачальники</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('ui.payments.index') }}">Платежі</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('ui.notifications.index') }}">Сповіщення</a></li>
                </ul>
                <span class="navbar-text small me-3">Blade · SSR · Laravel {{ app()->version() }}</span>
                <ul class="navbar-nav">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">Увійти</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('register') }}">Реєстрація</a>
                        </li>
                    @else
                        <li class="nav-item">
                            <span class="navbar-text me-2">{{ auth()->user()->name }}</span>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-light btn-sm">Вийти</button>
                            </form>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </div>

    <footer class="container-fluid px-4 mt-5 mb-4 text-muted small">
        <hr>
        <span>Лабораторна робота №8 · Автентифікація, авторизація та документування REST API · Варіант 15</span>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
