@extends('layouts.app')

@section('title', 'Головна сторінка')

@section('content')
    <div class="p-5 mb-4 bg-light rounded-3 shadow-sm">
        <h1 class="display-5 fw-bold">Система оплати комунальних послуг</h1>
        <p class="col-md-9 fs-5">
            Інформаційна система обліку постачальників, тарифів, споживачів,
            особових рахунків, лічильників, нарахувань і платежів.
        </p>
        <p class="col-md-9 text-muted">
            Лабораторна робота №7: представлення даних засобами Blade (SSR),
            успадкування макетів, компоненти та взаємодія через HTML-форми.
        </p>
        <a href="{{ route('ui.invoices.index') }}" class="btn btn-primary btn-lg">Перейти до каталогу рахунків</a>
        <a href="{{ route('ui.accounts.create') }}" class="btn btn-outline-primary btn-lg">Додати особовий рахунок</a>
    </div>

    <div class="row g-3">
        @foreach ([
            ['invoices', 'Рахунки', 'Нарахування, позиції та платежі'],
            ['accounts', 'Особові рахунки', 'Зв\'язки 1:M та M:M з тарифами'],
            ['providers', 'Постачальники', 'Довідник організацій'],
            ['tariffs', 'Тарифи', 'Тарифи на комунальні послуги'],
            ['consumers', 'Споживачі', 'Профілі користувачів'],
            ['meters', 'Лічильники', 'Облік показань'],
            ['meter-readings', 'Показники', 'Історія показань лічильників'],
            ['invoice-lines', 'Позиції', 'Деталізація рахунків'],
            ['payments', 'Платежі', 'Оплата рахунків'],
            ['notifications', 'Сповіщення', 'Повідомлення користувачам'],
            ['account-tariff', 'Рахунок–тариф', 'Проміжна таблиця M:M'],
            ['users', 'Користувачі', 'Облікові записи системи'],
        ] as [$slug, $title, $description])
            <div class="col-md-4">
                <div class="card entity-card h-100">
                    <div class="card-body">
                        <h2 class="h5 card-title">{{ $title }}</h2>
                        <p class="card-text text-muted small">{{ $description }}</p>
                        <a href="{{ route('ui.'.$slug.'.index') }}" class="btn btn-sm btn-outline-primary">Відкрити список</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
