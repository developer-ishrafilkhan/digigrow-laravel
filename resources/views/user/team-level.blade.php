@extends('layouts.app')
@section('title', 'Team Level (1-21)')
@section('breadcrumb', 'Team Details · Team Level')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Level Team (Levels 1 – 21)</h2>
            <p class="dg-card-subtitle">All downline members mapped across your 21-level tree</p>
        </div>
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <select name="level" class="dg-select" style="width:auto;">
                <option value="">All Levels (1–21)</option>
                @for($l = 1; $l <= 21; $l++)
                    <option value="{{ $l }}" @selected((int)$levelFilter === $l)>Level {{ $l }}</option>
                @endfor
            </select>
            <input name="q" type="text" class="dg-input" value="{{ $search }}" placeholder="Search member" style="width:190px;">
            <input name="from" type="date" class="dg-input" value="{{ $from }}" title="Registered from" style="width:auto;">
            <input name="to" type="date" class="dg-input" value="{{ $to }}" title="Registered to" style="width:auto;">
            <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Filter</button>
            @if($levelFilter || $search !== '' || $from || $to)
                <a href="{{ route('user.team-level') }}" class="dg-btn dg-btn-secondary dg-btn-sm">Clear</a>
            @endif
        </form>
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
                    <th>Level</th>
                    <th>Reg. Date</th>
                    <th>Activation Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($team as $idx => $row)
                    <tr>
                        <td>{{ ($team->firstItem() ?? 1) + $idx }}</td>
                        <td><strong>{{ $row->member_user_name }}</strong></td>
                        <td class="dg-mono">{{ $row->member_user_id }}</td>
                        <td>{{ $row->sponsor_name ?? '—' }}</td>
                        <td class="dg-mono">{{ $row->sponsor_id ?? '—' }}</td>
                        <td><span class="dg-badge dg-badge-info">Level {{ $row->level }}</span></td>
                        <td>{{ $row->registration_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $row->member?->activation_date?->format('d M Y') ?? '—' }}</td>
                        <td><span class="dg-badge {{ $row->status === 'Active' ? 'dg-badge-success' : 'dg-badge-warning' }}">{{ $row->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;color:var(--dg-muted);padding:20px;">No team members in this level.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $team->links() }}
</div>
@endsection
