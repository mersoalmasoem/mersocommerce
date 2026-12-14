@props(['name', 'class' => 'h-6 w-6'])

@switch($name)
    @case('search')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
    @break
    @case('cart')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" /></svg>
    @break
    @case('user')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" /></svg>
    @break
    @case('menu')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
    @break
    @case('x')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
    @break
    @case('star')
        <svg class="{{ $class }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M11.48 3.5c.16-.39.88-.39 1.04 0l2.13 5.11 5.52.44c.42.03.59.57.27.85l-4.2 3.6 1.28 5.38c.1.41-.35.75-.72.55L12 16.72l-4.8 2.71c-.37.2-.82-.14-.72-.55l1.28-5.38-4.2-3.6c-.32-.28-.15-.82.27-.85l5.52-.44L11.48 3.5Z" /></svg>
    @break
    @case('shirt')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 0 1-4.5 0V5.904M14.25 3.104v5.714a2.25 2.25 0 0 0 4.5 0V5.904M10.75 3.104A2.25 2.25 0 0 1 12 2.625c.621 0 1.184.25 1.594.655m4.622 13.73-1.25 3.994a.75.75 0 0 1-.716.496H7.75a.75.75 0 0 1-.716-.496L5.784 17.01M5.784 17.01l-1.12-4.48A2.25 2.25 0 0 1 6.846 9.75h2.904m8.466 7.26 1.12-4.48a2.25 2.25 0 0 0-2.182-2.78h-2.904" /></svg>
    @break
    @case('bag')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z" /></svg>
    @break
    @case('cup')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 3v1.5M4.5 8.25h16M6 3h12m-9.75 1.5V8.25m7.5-3.75V8.25m-7.5 0h7.5c0 2.485-.424 4.867-1.227 7.07A15.79 15.79 0 0 1 12 18.75c-1.118 0-2.185-.19-3.18-.53C7.808 15.91 7.2 12.377 8.25 8.25Z" transform="scale(0.95) translate(0.6 0.6)" /><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M7.5 21h9" opacity=".45" /></svg>
    @break
    @case('tag')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607l-9.58-9.581A2.25 2.25 0 0 0 9.568 3Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" /></svg>
    @break
    @case('gift')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.25v8.25a2.25 2.25 0 0 1-2.25 2.25H5.25a2.25 2.25 0 0 1-2.25-2.25v-8.25m18 0H3m18 0A2.25 2.25 0 0 0 18.75 9H5.25A2.25 2.25 0 0 0 3 11.25m18 0v-1.5A2.25 2.25 0 0 0 18.75 7.5h-4.5A2.25 2.25 0 0 0 12 9.75v1.5m-9-1.5V8.25A2.25 2.25 0 0 1 5.25 6h4.5A2.25 2.25 0 0 1 12 8.25v3" /></svg>
    @break
    @case('book')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3-.512v14.25A9.987 9.987 0 0 0 18 18a8.967 8.967 0 0 0-6-2.292m0-9.708v14.25" /></svg>
    @break
    @case('truck')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" /></svg>
    @break
    @case('shield')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" /></svg>
    @break
    @case('arrow')
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
    @break
    @default
        <svg class="{{ $class }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5-.75 3v13.5c0 .621.504 1.125 1.125 1.125h19.25c.621 0 1.125-.504 1.125-1.125V7.5Z" opacity="0" /><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.75V16.5M12 3.75v13.5m-3.75-14.25v13.5" opacity="0" /><rect x="3" y="3" width="18" height="18" rx="4" /></svg>
@endswitch
