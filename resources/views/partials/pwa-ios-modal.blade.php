{{-- iPhone / iPad: Safari has no install prompt, so explain Add to Home Screen. --}}
<div class="dg-modal-backdrop" id="dg-ios-install" role="dialog" aria-modal="true" aria-labelledby="dg-ios-install-title">
    <div class="dg-modal" style="text-align:center;">
        <img src="{{ asset('assets/pwa/icon-192.png') }}" alt="" style="width:64px;height:64px;border-radius:15px;margin-bottom:10px;">
        <h3 id="dg-ios-install-title" style="margin:0 0 6px;font-size:18px;">Install DigiGrow</h3>
        <p style="margin:0 0 16px;color:var(--dg-muted);font-size:14px;">Add DigiGrow to your Home Screen to open it like an app.</p>
        <ol class="dg-ios-steps">
            <li>Tap the <strong>Share</strong> button
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" y1="2" x2="12" y2="15"/></svg>
                in Safari's toolbar</li>
            <li>Scroll down and tap <strong>Add to Home Screen</strong></li>
            <li>Tap <strong>Add</strong> at the top right</li>
        </ol>
        <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:16px;">
            <button type="button" class="dg-btn dg-btn-secondary dg-btn-sm" data-ios-install-close>Close</button>
            <button type="button" class="dg-btn dg-btn-primary dg-btn-sm" data-ios-install-done>I've added it</button>
        </div>
    </div>
</div>
