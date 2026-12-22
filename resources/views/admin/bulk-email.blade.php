@extends('layouts.app')
@section('title', 'Bulk Email')
@section('breadcrumb', 'Bulk Email')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Send Email to Members</h2>
            <p class="dg-card-subtitle">Write once and send to every member in one click. Each member gets their own email. You can use <span class="dg-mono">{name}</span>, <span class="dg-mono">{user_id}</span> and <span class="dg-mono">{email}</span> in the subject and message.</p>
        </div>
    </div>

    @unless($mailReady)
        <div class="dg-alert dg-alert-error">Email is not set up yet. Add your SMTP details in <a href="{{ route('admin.settings') }}">Admin → Settings</a> first.</div>
    @endunless

    <form id="bulk-form" data-url="{{ route('admin.bulk-email.send') }}">
        <div class="dg-form-group">
            <label class="dg-label">Send to</label>
            <select name="audience" class="dg-select">
                @foreach($audiences as $key => $a)
                    <option value="{{ $key }}">{{ $a['label'] }} ({{ $a['count'] }})</option>
                @endforeach
            </select>
        </div>
        <div class="dg-form-group">
            <label class="dg-label">Subject</label>
            <input name="subject" class="dg-input" maxlength="190" required placeholder="Important update for {name}">
        </div>
        <div class="dg-form-group">
            <label class="dg-label">Message</label>
            <textarea name="body" class="dg-textarea" rows="10" required placeholder="Hello {name},&#10;&#10;Write your message here…"></textarea>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" id="bulk-preview" class="dg-btn dg-btn-secondary" @disabled(!$mailReady)>Send Preview to Me ({{ auth()->user()->email }})</button>
            <button type="submit" class="dg-btn dg-btn-primary" @disabled(!$mailReady)>Send to All Selected Members</button>
        </div>
    </form>

    @include('admin.partials.bulk-progress', ['id' => 'bulk'])
</div>
@endsection

@push('scripts')
@include('admin.partials.bulk-runner')
<script>
(function () {
    const f = document.getElementById('bulk-form');
    const payload = (extra) => Object.assign({ audience: f.audience.value, subject: f.subject.value, body: f.body.value }, extra || {});
    const valid = () => f.reportValidity();

    document.getElementById('bulk-preview').addEventListener('click', function () {
        if (!valid()) return;
        dgRunBulk({ id: 'bulk', url: f.dataset.url, total: 1, payload: payload({ preview: true }), button: this });
    });

    f.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!valid()) return;
        const label = f.audience.options[f.audience.selectedIndex].text;
        if (!confirm('Send this email to: ' + label + '?')) return;
        dgRunBulk({
            id: 'bulk',
            url: f.dataset.url,
            total: parseInt(label.match(/\((\d+)\)\s*$/)[1], 10),
            payload: payload(),
            button: f.querySelector('button[type=submit]')
        });
    });
})();
</script>
@endpush
