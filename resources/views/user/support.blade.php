@extends('layouts.app')
@section('title', 'Help Center')
@section('breadcrumb', 'Support / Help Center')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">Submit Support Request</h2>
                <p class="dg-card-subtitle">Direct support email: {{ $supportEmail }} · ID: {{ $user->user_id }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('user.support.store') }}">
            @csrf
            <div class="dg-form-group">
                <label class="dg-label">Subject</label>
                <input name="subject" type="text" class="dg-input" placeholder="E.g. Deposit verification, KYC query" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Message</label>
                <textarea name="message" rows="4" class="dg-textarea" placeholder="Describe your request with UTR or Slot number..." required></textarea>
            </div>
            <button type="submit" class="dg-btn dg-btn-primary">Send Message</button>
        </form>
    </div>

    <div class="dg-card">
        <div class="dg-card-header">
            <h2 class="dg-card-title">My Support Tickets</h2>
        </div>
        @forelse($tickets as $t)
            <div style="background:var(--dg-surface-2);border:1px solid var(--dg-border);border-radius:10px;padding:12px;margin-bottom:10px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                    <strong>{{ $t->ticket_no }} · {{ $t->subject }}</strong>
                    <span class="dg-badge {{ $t->status === 'Open' ? 'dg-badge-warning' : 'dg-badge-success' }}">{{ $t->status }}</span>
                </div>
                <div style="font-size:13px;color:var(--dg-muted);">{{ $t->message }}</div>
                @if($t->admin_reply)
                    <div style="margin-top:8px;padding-top:8px;border-top:1px solid var(--dg-border);font-size:13px;color:var(--dg-success);">
                        <strong>Admin Reply:</strong> {{ $t->admin_reply }}
                    </div>
                @endif
            </div>
        @empty
            <p style="color:var(--dg-muted);">No support tickets submitted yet.</p>
        @endforelse
    </div>
</div>
@endsection
