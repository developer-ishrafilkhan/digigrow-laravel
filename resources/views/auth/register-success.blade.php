@extends('layouts.auth')
@section('title', 'Registration Successful · DigiGrow')

@section('content')
<div style="text-align:center;">
    <h2 style="margin:0 0 6px;font-size:20px;">Registration Successful</h2>
    <p style="margin:0 0 16px;color:var(--dg-muted);font-size:14px;">Your DigiGrow account is ready.</p>
    <a href="{{ route('user.dashboard') }}" class="dg-btn dg-btn-primary" style="width:100%;">Go to Dashboard</a>
</div>

<div class="dg-modal-backdrop open" id="dg-reg-success" role="dialog" aria-modal="true" aria-labelledby="dg-reg-success-title"
     data-dashboard-url="{{ route('user.dashboard') }}"
     data-user-id="{{ $credentials['user_id'] }}"
     data-name="{{ $credentials['name'] }}"
     data-password="{{ $credentials['password'] }}"
     data-logo="{{ asset('assets/img/logo.png') }}">
    <div class="dg-modal dg-reg-modal">
        <button type="button" class="dg-reg-x" data-reg-close aria-label="Close and go to dashboard">×</button>
        <div class="dg-reg-check" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <h3 id="dg-reg-success-title" style="margin:0 0 4px;font-size:19px;">Registration Successful!</h3>
        <p style="margin:0 0 16px;color:var(--dg-muted);font-size:13.5px;">Save these login details. The password will not be shown again.</p>

        <dl class="dg-reg-details">
            <div><dt>User ID</dt><dd class="dg-mono">{{ $credentials['user_id'] }}</dd></div>
            <div><dt>Name</dt><dd>{{ $credentials['name'] }}</dd></div>
            <div><dt>Password</dt><dd class="dg-mono">{{ $credentials['password'] }}</dd></div>
        </dl>

        <div class="dg-reg-actions">
            <button type="button" class="dg-btn dg-btn-secondary" data-reg-save>Save as Image</button>
            <button type="button" class="dg-btn dg-btn-primary" data-reg-close>Continue to Dashboard</button>
        </div>
    </div>
</div>

<script>
(function () {
    var box = document.getElementById('dg-reg-success');
    if (!box) { return; }
    var d = box.dataset;
    var leaving = false;

    function goToDashboard(delay) {
        if (leaving) { return; }
        leaving = true;
        setTimeout(function () { window.location.replace(d.dashboardUrl); }, delay || 0);
    }

    function roundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    function fitText(ctx, text, maxWidth, size, weight, family) {
        do {
            ctx.font = weight + ' ' + size + 'px ' + family;
            size -= 1;
        } while (ctx.measureText(text).width > maxWidth && size > 14);
    }

    function drawCard(logo) {
        var W = 900, H = 640, c = document.createElement('canvas');
        c.width = W; c.height = H;
        var ctx = c.getContext('2d');
        var sans = '"Segoe UI", Roboto, Helvetica, Arial, sans-serif';
        var mono = 'ui-monospace, "SF Mono", Menlo, Consolas, monospace';

        ctx.fillStyle = '#faf9f6';
        ctx.fillRect(0, 0, W, H);

        var grad = ctx.createLinearGradient(0, 0, W, 0);
        grad.addColorStop(0, '#b45309'); grad.addColorStop(0.45, '#d97706'); grad.addColorStop(1, '#f59e0b');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, W, 150);

        if (logo) {
            var lh = 54, lw = logo.naturalWidth * (lh / logo.naturalHeight);
            ctx.drawImage(logo, 48, 48, lw, lh);
        } else {
            ctx.fillStyle = '#ffffff';
            ctx.font = '700 40px ' + sans;
            ctx.fillText('DigiGrow', 48, 92);
        }
        ctx.fillStyle = '#ffffff';
        ctx.textAlign = 'right';
        ctx.font = '700 30px ' + sans;
        ctx.fillText('Registration Successful', W - 48, 86);
        ctx.font = '400 18px ' + sans;
        ctx.fillText('Your DigiGrow login details', W - 48, 116);
        ctx.textAlign = 'left';

        var rows = [['User ID', d.userId, mono], ['Name', d.name, sans], ['Password', d.password, mono]];
        rows.forEach(function (row, i) {
            var y = 190 + i * 118;
            ctx.fillStyle = '#ffffff';
            roundRect(ctx, 48, y, W - 96, 96, 16);
            ctx.fill();
            ctx.strokeStyle = '#e4cfa0'; ctx.lineWidth = 2; ctx.stroke();
            ctx.fillStyle = '#78716c';
            ctx.font = '600 18px ' + sans;
            ctx.fillText(row[0].toUpperCase(), 76, y + 36);
            ctx.fillStyle = '#1c1917';
            fitText(ctx, row[1], W - 152, 32, '700', row[2]);
            ctx.fillText(row[1], 76, y + 76);
        });

        ctx.fillStyle = '#78716c';
        ctx.font = '400 16px ' + sans;
        var stamp = new Date().toLocaleString('en-IN', { timeZone: 'Asia/Kolkata', dateStyle: 'medium', timeStyle: 'short' });
        ctx.fillText('Keep this image private. Saved ' + stamp + ' IST · ' + window.location.host, 48, H - 30);
        return c;
    }

    function download(canvas) {
        var name = 'DigiGrow-' + d.userId + '.png';
        canvas.toBlob(function (blob) {
            if (!blob) { goToDashboard(0); return; }
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url; a.download = name;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
            goToDashboard(900);
        }, 'image/png');
    }

    box.querySelector('[data-reg-save]').addEventListener('click', function () {
        this.disabled = true;
        this.textContent = 'Saving…';
        var logo = new Image();
        logo.onload = function () { download(drawCard(logo)); };
        logo.onerror = function () { download(drawCard(null)); };
        logo.src = d.logo;
    });

    box.querySelectorAll('[data-reg-close]').forEach(function (btn) {
        btn.addEventListener('click', function () { goToDashboard(0); });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { goToDashboard(0); }
    });
})();
</script>
@endsection
