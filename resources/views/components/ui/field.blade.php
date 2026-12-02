@props(['label', 'name', 'error' => null, 'hint' => null])

@php
    $hintId = $hint ? $name.'-hint' : null;
    $errorId = $error ? $name.'-error' : null;
@endphp

<div data-field data-hint-id="{{ $hintId }}" data-error-id="{{ $errorId }}" {{ $attributes }}>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p id="{{ $hintId }}" class="help">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $errorId }}" class="error">{{ $error }}</p>
    @endif
</div>
