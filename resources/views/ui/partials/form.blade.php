@if ($errors->any())
    <div class="alert alert-danger">
        <strong>Виправте помилки у формі нижче:</strong>
        <ul class="mb-0 mt-2">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $mode === 'edit' ? route("ui.{$entity}.update", $item->getKey()) : route("ui.{$entity}.store") }}" method="POST">
    @csrf
    @if ($mode === 'edit')
        @method('PUT')
    @endif

    @foreach ($definition['fields'] as $name => $field)
        @switch($field['type'])
            @case('select')
                <div class="mb-3">
                    <label for="{{ $name }}" class="form-label">{{ $field['label'] }}</label>
                    <select name="{{ $name }}" id="{{ $name }}"
                            class="form-select @error($name) is-invalid @enderror">
                        <option value="">-- Оберіть значення --</option>
                        @foreach ($options[$name] ?? [] as $option)
                            <option value="{{ $option['id'] }}"
                                {{ old($name, $values[$name] ?? '') == $option['id'] ? 'selected' : '' }}>
                                {{ $option['label'] }}
                            </option>
                        @endforeach
                    </select>
                    @error($name)
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                @break

            @case('checkboxes')
                <div class="mb-3">
                    <label class="form-label d-block">{{ $field['label'] }}</label>
                    <div class="border rounded p-3 bg-white">
                        @forelse ($options[$name] ?? [] as $option)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input @error($name) is-invalid @enderror"
                                       type="checkbox" name="{{ $name }}[]"
                                       id="{{ $name }}_{{ $option['id'] }}" value="{{ $option['id'] }}"
                                       {{ in_array($option['id'], old($name, $selected[$name] ?? [])) ? 'checked' : '' }}>
                                <label class="form-check-label" for="{{ $name }}_{{ $option['id'] }}">
                                    {{ $option['label'] }}
                                </label>
                            </div>
                        @empty
                            <span class="text-muted small">Довідник порожній.</span>
                        @endforelse
                    </div>
                    @error($name)
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
                @break

            @case('checkbox')
                <div class="mb-3 form-check">
                    <input type="hidden" name="{{ $name }}" value="0">
                    <input class="form-check-input" type="checkbox" name="{{ $name }}"
                           id="{{ $name }}" value="1"
                           {{ old($name, $values[$name] ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="{{ $name }}">{{ $field['label'] }}</label>
                    @error($name)
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
                @break

            @case('textarea')
                <div class="mb-3">
                    <label for="{{ $name }}" class="form-label">{{ $field['label'] }}</label>
                    <textarea name="{{ $name }}" id="{{ $name }}" rows="4"
                              class="form-control @error($name) is-invalid @enderror">{{ old($name, $values[$name] ?? '') }}</textarea>
                    @error($name)
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                @break

            @default
                <x-form.input
                    :name="$name"
                    :label="$field['label']"
                    :type="$field['type']"
                    :value="$values[$name] ?? ''"
                    :required="in_array('required', $field['rules'] ?? [])"
                    :step="$field['attributes']['step'] ?? null"
                />
                @break
        @endswitch
    @endforeach

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn {{ $mode === 'edit' ? 'btn-primary' : 'btn-success' }}">
            {{ $mode === 'edit' ? 'Оновити' : 'Зберегти' }}
        </button>
        <a href="{{ route("ui.{$entity}.index") }}" class="btn btn-secondary">Скасувати</a>
    </div>
</form>
