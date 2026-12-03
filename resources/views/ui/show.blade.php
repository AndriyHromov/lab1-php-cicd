@extends('layouts.app')

@section('title', 'Перегляд '. $definition['single'])

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">{{ $definition['title'] }} #{{ $item->getKey() }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route("ui.{$entity}.index") }}" class="btn btn-secondary">До списку</a>
            @php($hasPolicy = \Illuminate\Support\Facades\Gate::getPolicyFor($item) !== null)
            @if (auth()->check() && (! $hasPolicy || auth()->user()->can('update', $item)))
                <a href="{{ route("ui.{$entity}.edit", $item->getKey()) }}" class="btn btn-warning">Редагувати</a>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card entity-card">
                <div class="card-header bg-white"><h2 class="h6 mb-0">Основні дані</h2></div>
                <table class="table table-sm mb-0">
                    <tbody>
                        @foreach ($definition['fields'] as $name => $field)
                            @if ($field['type'] === 'password')
                                @continue
                            @endif
                            <tr>
                                <th style="width: 40%">{{ $field['label'] }}</th>
                                <td>
                                    @if ($field['type'] === 'checkboxes')
                                        @forelse ($item->{$field['pivot']} as $related)
                                            <span class="badge bg-secondary">{{ $related->name }}</span>
                                        @empty
                                            <span class="text-muted">—</span>
                                        @endforelse
                                    @elseif ($field['type'] === 'select' && isset($field['options']))
                                        {{ data_get($item, $name) ? '#'.data_get($item, $name) : '—' }}
                                    @elseif (is_bool($item->{$name}))
                                        <span class="badge {{ $item->{$name} ? 'bg-success' : 'bg-secondary' }}">{{ $item->{$name} ? 'Так' : 'Ні' }}</span>
                                    @else
                                        {{ $item->{$name} ?? '—' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if (! empty($definition['relations']))
            <div class="col-lg-5">
                <div class="card entity-card">
                    <div class="card-header bg-white"><h2 class="h6 mb-0">Пов'язані сутності (Eager Loading)</h2></div>
                    <div class="card-body relation-list">
                        @foreach ($definition['relations'] as $relation => $labelField)
                            @php($relatedItems = $item->{$relation} instanceof \Illuminate\Support\Collection ? $item->{$relation} : collect([$item->{$relation}])->filter())
                            <h3 class="h6 mt-2">{{ $relation }}</h3>
                            @forelse ($relatedItems as $related)
                                <div class="small">
                                    #{{ $related->getKey() }} — {{ data_get($related, $labelField, '—') }}
                                </div>
                            @empty
                                <div class="text-muted small">Немає пов'язаних записів.</div>
                            @endforelse
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
