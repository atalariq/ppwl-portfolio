@props(['href', 'active' => false])

<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->class(['sidebar-link', 'sidebar-link-active' => $active]) }}>
    {{ $slot }}
</a>
