{{-- "Install App" button: hidden until the browser can install, hidden again once installed. --}}
<button type="button" class="dg-install-btn {{ $class ?? '' }}" data-pwa-install hidden aria-label="Install DigiGrow app">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/></svg>
    <span>Install App</span>
</button>
