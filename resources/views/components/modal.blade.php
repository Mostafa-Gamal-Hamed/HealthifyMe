@props(['name', 'show' => false, 'maxWidth' => '2xl'])
@php
    $maxWidth = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-xl', '2xl' => 'sm:max-w-2xl'][$maxWidth];
@endphp
<dialog id="{{ $name }}" data-dialog @if($show) data-initial-open @endif
    aria-label="{{ __('Account confirmation') }}"
    class="w-full {{ $maxWidth }} rounded-lg bg-white shadow-xl p-0 m-auto backdrop:bg-gray-900/75">
    {{ $slot }}
</dialog>
