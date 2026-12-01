@extends('layouts.app')

@section('title', 'Додати '. $definition['single'])

@section('content')
    <div class="card entity-card mx-auto" style="max-width: 860px;">
        <div class="card-header bg-white">
            <h2 class="h5 mb-0">Створення: {{ $definition['title'] }}</h2>
        </div>
        <div class="card-body">
            @include('ui.partials.form', ['mode' => 'create'])
        </div>
    </div>
@endsection
