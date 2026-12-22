@extends('layouts.app')
@section('title', 'Settings')
@section('breadcrumb', 'Settings')

@section('content')
<div class="dg-card" style="margin-bottom:18px;">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Email (SMTP) Settings</h2>
            <p class="dg-card-subtitle">The account the platform sends email from. For a Hostinger mailbox use smtp.hostinger.com, port 465, SSL, with the full mailbox address as username.</p>
        </div>
        <span class="dg-badge {{ $mailReady ? 'dg-badge-success' : 'dg-badge-warning' }}">{{ $mailReady ? 'Configured' : 'Not set up' }}</span>
    </div>

    <form method="POST" action="{{ route('admin.settings.mail') }}">
        @csrf
        <div class="dg-grid dg-grid-3">
            <div class="dg-form-group">
                <label class="dg-label">SMTP Host</label>
                <input name="host" class="dg-input" value="{{ old('host', $mail['host']) }}" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Port</label>
                <input name="port" type="number" class="dg-input" value="{{ old('port', $mail['port']) }}" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Encryption</label>
                <select name="encryption" class="dg-select">
                    <option value="ssl" @selected(old('encryption', $mail['encryption']) === 'ssl')>SSL (port 465)</option>
                    <option value="tls" @selected(old('encryption', $mail['encryption']) === 'tls')>TLS (port 587)</option>
                </select>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Username (mailbox)</label>
                <input name="username" class="dg-input" value="{{ old('username', $mail['username']) }}" placeholder="noreply@example.com" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Password</label>
                <input name="password" type="password" class="dg-input" autocomplete="new-password" placeholder="{{ $mail['password'] !== '' ? '•••••••• (saved, leave blank to keep)' : 'Mailbox password' }}">
            </div>
            <div class="dg-form-group">
                <label class="dg-label">From Email</label>
                <input name="from_address" type="email" class="dg-input" value="{{ old('from_address', $mail['from_address']) }}" placeholder="noreply@example.com" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">From Name</label>
                <input name="from_name" class="dg-input" value="{{ old('from_name', $mail['from_name']) }}" required>
            </div>
        </div>
        <button type="submit" class="dg-btn dg-btn-primary">Save Email Settings</button>
    </form>

    <form method="POST" action="{{ route('admin.settings.mail.test') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:16px;padding-top:16px;border-top:1px solid var(--dg-border);">
        @csrf
        <input name="test_to" type="email" class="dg-input" style="flex:1;min-width:240px;" value="{{ old('test_to', auth()->user()->email) }}" required>
        <button type="submit" class="dg-btn dg-btn-secondary" @disabled(!$mailReady)>Send Test Email</button>
    </form>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Send New Password to All Users</h2>
            <p class="dg-card-subtitle">The platform creates a new random password for each member and emails it with their User ID. A password is only changed after its email is sent, so a failed email never locks anyone out. Admin accounts are not changed.</p>
        </div>
    </div>

    @unless($mailReady)
        <div class="dg-alert dg-alert-error">Set up and test the email settings above first. Password reset is disabled until email works.</div>
    @endunless

    @if($lastReset)
        <div class="dg-alert dg-alert-info">Last run: {{ $lastReset['at'] }} by {{ $lastReset['by'] }} · {{ $lastReset['audience'] }} · {{ $lastReset['sent'] }} sent, {{ $lastReset['failed'] }} failed.</div>
    @endif

    <form id="pw-form" data-url="{{ route('admin.settings.password-reset') }}" data-finish-url="{{ route('admin.settings.password-reset.finished') }}">
        <div class="dg-grid dg-grid-2">
            <div class="dg-form-group">
                <label class="dg-label">Send to</label>
                <select name="audience" class="dg-select">
                    @foreach($audiences as $key => $a)
                        <option value="{{ $key }}">{{ $a['label'] }} ({{ $a['count'] }})</option>
                    @endforeach
                </select>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Type RESET to confirm</label>
                <input name="confirm" class="dg-input" autocomplete="off" placeholder="RESET">
            </div>
        </div>
        <button type="submit" class="dg-btn dg-btn-danger" @disabled(!$mailReady)>Generate &amp; Email New Passwords</button>
    </form>

    @include('admin.partials.bulk-progress', ['id' => 'pw'])
</div>
@endsection

@push('scripts')
@include('admin.partials.bulk-runner')
<script>
document.getElementById('pw-form').addEventListener('submit', function (e) {
    e.preventDefault();
    const f = e.target;
    const audience = f.audience.value;
    const label = f.audience.options[f.audience.selectedIndex].text;
    if (f.confirm.value.trim() !== 'RESET') { alert('Type RESET in the confirm box to continue.'); return; }
    if (!confirm('Create new passwords and email them to: ' + label + '?\n\nTheir current passwords will stop working.')) return;

    dgRunBulk({
        id: 'pw',
        url: f.dataset.url,
        total: parseInt(label.match(/\((\d+)\)\s*$/)[1], 10),
        payload: { audience: audience, confirm: 'RESET' },
        button: f.querySelector('button'),
        onDone: function (sent, failed) {
            fetch(f.dataset.finishUrl, {
                method: 'POST',
                headers: dgJsonHeaders(),
                body: JSON.stringify({ audience: audience, sent: sent, failed: failed })
            });
            f.confirm.value = '';
        }
    });
});
</script>
@endpush
