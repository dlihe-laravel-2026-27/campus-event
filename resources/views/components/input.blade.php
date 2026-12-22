@props(['name', 'label', 'type' => 'text', 'value' => ''])

<div class="mb-3">
    {{-- "for" must match the input's id, so clicking the label puts the cursor in the input. --}}
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>

    {{--
        old() refills what the user typed when the form comes back with errors.
        {{ $attributes }} prints any extra attributes the page passes in, like required or min="1".
    --}}
    <input
        type="{{ $type }}"
        id="{{ $name }}"
        name="{{ $name }}"
        value="{{ old($name, $value) }}"
        class="form-control @error($name) is-invalid @enderror"
        {{ $attributes }}
    >

    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
