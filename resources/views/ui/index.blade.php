@extends('layouts.app')

@section('title', $definition['title'])

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-0">{{ $definition['title'] }}</h1>
            <small class="text-muted">Сторінка {{ $items->currentPage() }} з {{ $items->lastPage() }} · {{ $items->total() }} записів</small>
        </div>
        @auth
            <a href="{{ route("ui.{$entity}.create") }}" class="btn btn-primary">Додати новий запис</a>
        @endauth
    </div>

    <div class="table-responsive shadow-sm bg-white rounded">
        <table class="table table-bordered table-striped table-hover mb-0">
            <thead class="table-dark">
                <tr>
                    @foreach ($definition['columns'] as $label)
                        <th>{{ $label }}</th>
                    @endforeach
                    <th>Дії</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        @foreach (array_keys($definition['columns']) as $accessor)
                            <td>
                                @if ($accessor === 'id')
                                    <a href="{{ route("ui.{$entity}.show", $item->getKey()) }}">#{{ $item->getKey() }}</a>
                                @else
                                    @php($value = data_get($item, $accessor))
                                    @if (is_bool($value))
                                        <span class="badge {{ $value ? 'bg-success' : 'bg-secondary' }}">{{ $value ? 'Так' : 'Ні' }}</span>
                                    @elseif ($value === null || $value === '')
                                        <span class="text-muted">—</span>
                                    @else
                                        {{ $value }}
                                    @endif
                                @endif
                            </td>
                        @endforeach
                        <td class="text-nowrap">
                            <a href="{{ route("ui.{$entity}.show", $item->getKey()) }}" class="btn btn-sm btn-info">Перегляд</a>
                            @php($hasPolicy = \Illuminate\Support\Facades\Gate::getPolicyFor($item) !== null)
                            @if (auth()->check() && (! $hasPolicy || auth()->user()->can('update', $item)))
                                <a href="{{ route("ui.{$entity}.edit", $item->getKey()) }}" class="btn btn-sm btn-warning">Редаг.</a>
                            @endif
                            @if (auth()->check() && (! $hasPolicy || auth()->user()->can('delete', $item)))
                                <form action="{{ route("ui.{$entity}.destroy", $item->getKey()) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Дійсно видалити запис?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Видалити</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($definition['columns']) + 1 }}" class="text-center py-4">
                            Записів не знайдено.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $items->links('pagination::bootstrap-5') }}</div>
@endsection
