@extends('layouts.app')

@section('title', 'Вхід у систему')

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="card entity-card">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Вхід у систему</h1>

                    <form method="POST" action="{{ route('login.store') }}">
                        @csrf

                        <x-form.input name="email" label="Email" type="email" required autocomplete="email" />
                        <x-form.input name="password" label="Пароль" type="password" required autocomplete="current-password" />

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember"
                                   value="1" @checked(old('remember'))>
                            <label class="form-check-label" for="remember">Запам'ятати мене</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Увійти</button>
                    </form>

                    <p class="mt-3 mb-0 small text-muted">
                        Немає облікового запису?
                        <a href="{{ route('register') }}">Зареєструватися</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
