@props(['variant' => 'info'])

<div {{ $attributes->class('alert alert-'.$variant) }} role="{{ $variant === 'danger' ? 'alert' : 'status' }}">
    {{ $slot }}
</div>
