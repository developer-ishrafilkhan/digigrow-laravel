@extends('layouts.app')
@section('title', 'Admin Help Center')
@section('breadcrumb', 'Help Center')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Member Support Tickets</h2>
            <p class="dg-card-subtitle">Public Helpdesk Email: {{ $supportEmail }}</p>
        </div>
    </div>

    @forelse($tickets as $t)
        <div style="background:var(--dg-surface-2);border:1px solid var(--dg-border);border-radius:10px;padding:14px;margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                <div><strong>{{ $t->ticket_no }} · {{ $t->subject }}</strong> — {{ $t->user_name }} (<span class="dg-mono">{{ $t->user_id }}</span>)</div>
                <span class="dg-badge {{ $t->status === 'Open' ? 'dg-badge-warning' : 'dg-badge-success' }}">{{ $t->status }}</span>
            </div>
            <p style="margin:6px 0 10px;color:var(--dg-muted);">{{ $t->message }}</p>

            <form method="POST" action="{{ route('admin.support.reply', $t) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                @csrf
                <input name="admin_reply" type="text" class="dg-input" value="{{ $t->admin_reply }}" placeholder="Write admin reply..." style="flex:1;min-width:240px;" required>
                <select name="status" class="dg-select" style="width:auto;">
                    <option value="Answered" @selected($t->status === 'Answered')>Answered</option>
                    <option value="Closed" @selected($t->status === 'Closed')>Closed</option>
                </select>
                <button type="submit" class="dg-btn dg-btn-primary dg-btn-sm">Send Reply</button>
            </form>
        </div>
    @empty
        <p style="color:var(--dg-muted);">No member support tickets yet.</p>
    @endforelse
    {{ $tickets->links() }}
</div>
@endsection
