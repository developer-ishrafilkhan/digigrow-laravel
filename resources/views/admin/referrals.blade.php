@extends('layouts.app')
@section('title', 'Admin Referrals')
@section('breadcrumb', 'My Referrals')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Direct Referrals Under Admin Root ({{ $referrals->total() }})</h2>
    </div>
    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>User Name</th>
                    <th>User ID</th>
                    <th>Sponsor Name</th>
                    <th>Sponsor ID</th>
                    <th>Email</th>
                    <th>Contact</th>
                    <th>Reg. Date</th>
                    <th>Activation Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($referrals as $idx => $r)
                    <tr>
                        <td>{{ ($referrals->firstItem() ?? 1) + $idx }}</td>
                        <td><strong>{{ $r->user_name }}</strong></td>
                        <td class="dg-mono">{{ $r->user_id }}</td>
                        <td>{{ $r->sponsor_name ?? '—' }}</td>
                        <td class="dg-mono">{{ $r->sponsor_id ?? '—' }}</td>
                        <td>{{ $r->email }}</td>
                        <td>{{ $r->contact }}</td>
                        <td>{{ $r->registration_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $r->activation_date?->format('d M Y') ?? 'Not activated' }}</td>
                        <td><span class="dg-badge {{ $r->status === 'Active' ? 'dg-badge-success' : 'dg-badge-warning' }}">{{ $r->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;color:var(--dg-muted);padding:20px;">No direct referrals yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $referrals->links() }}
</div>
@endsection
