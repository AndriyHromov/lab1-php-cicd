@extends('layouts.app')

@section('title', 'Редагувати '. $definition['single'])

@section('content')
    <div class="card entity-card mx-auto" style="max-width: 860px;">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h2 class="h5 mb-0">Редагування #{{ $item->getKey() }}</h2>
            <a href="{{ route("ui.{$entity}.show", $item->getKey()) }}" class="btn btn-sm btn-outline-secondary">Перегляд</a>
        </div>
        <div class="card-body">
            @include('ui.partials.form', ['mode' => 'edit'])
        </div>
    </div>
@endsection
