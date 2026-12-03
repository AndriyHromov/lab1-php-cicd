@extends('layouts.app')

@section('title', 'Реєстрація')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card entity-card">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Реєстрація користувача</h1>

                    <form method="POST" action="{{ route('register.store') }}">
                        @csrf

                        <x-form.input name="name" label="Ім'я та прізвище" required autocomplete="name" />
                        <x-form.input name="email" label="Email" type="email" required autocomplete="email" />
                        <x-form.input name="password" label="Пароль (мінімум 8 символів)" type="password" required
                                      autocomplete="new-password" />
                        <x-form.input name="password_confirmation" label="Підтвердження пароля" type="password" required
                                      autocomplete="new-password" />

                        <button type="submit" class="btn btn-success w-100">Зареєструватися</button>
                    </form>

                    <p class="mt-3 mb-0 small text-muted">
                        Уже маєте акаунт?
                        <a href="{{ route('login') }}">Увійти</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
