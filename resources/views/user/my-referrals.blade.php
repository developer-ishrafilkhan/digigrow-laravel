@extends('layouts.app')
@section('title', 'My Referrals')
@section('breadcrumb', 'Team Details · My Referrals')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-stat-card">
        <div class="dg-stat-label">Total Direct Referrals (L1)</div>
        <div class="dg-stat-value">{{ $totalDirects }}</div>
    </div>
    <div class="dg-stat-card">
        <div class="dg-stat-label">Active Direct Referrals</div>
        <div class="dg-stat-value accent">{{ $activeDirects }}</div>
        <div class="dg-stat-sub">5 active directs unlock Team Rewards &amp; up to 21 Levels</div>
    </div>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">My Referral Team</h2>
        <form method="GET" style="display:flex;gap:8px;">
            <input name="q" type="text" class="dg-input" value="{{ $search }}" placeholder="Search name, ID, email" style="width:220px;">
            <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Search</button>
        </form>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>User Name</th>
                    <th>User ID</th>
                    <th>Email</th>
                    <th>Mobile</th>
                    <th>Reg. Date</th>
                    <th>Activation Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($referrals as $r)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($referrals, $loop->index) }}</td>
                        <td><strong>{{ $r->user_name }}</strong></td>
                        <td class="dg-mono">{{ $r->user_id }}</td>
                        <td>{{ $r->email }}</td>
                        <td>{{ $r->contact }}</td>
                        <td>{{ $r->registration_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $r->activation_date?->format('d M Y') ?? '—' }}</td>
                        <td><span class="dg-badge {{ $r->status === 'Active' ? 'dg-badge-success' : 'dg-badge-warning' }}">{{ $r->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--dg-muted);padding:20px;">No direct referrals found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $referrals->links() }}
</div>
@endsection
