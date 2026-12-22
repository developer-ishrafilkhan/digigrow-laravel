@extends('layouts.app')
@section('title', 'Admin Team Level')
@section('breadcrumb', 'Team Level')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <h2 class="dg-card-title">Organization Downline Tree ({{ $team->total() }})</h2>
        <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
            <select name="level" class="dg-select" style="width:auto;">
                <option value="">All Levels</option>
                @for($l = 1; $l <= 21; $l++)
                    <option value="{{ $l }}" @selected((int)$levelFilter === $l)>Level {{ $l }}</option>
                @endfor
            </select>
            <input name="q" type="text" class="dg-input" value="{{ $search }}" placeholder="Search member" style="width:190px;">
            @include('admin.partials.date-range')
            <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Filter</button>
            @if($from || $to)
                <a href="{{ request()->fullUrlWithQuery(['from' => null, 'to' => null, 'page' => null]) }}" class="dg-filter-clear">Clear dates</a>
            @endif
        </form>
    </div>

    <div class="dg-table-wrap">
        <table class="dg-table">
            <thead>
                <tr>
                    <th>S.No.</th>
                    <th>Member</th>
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
                        <td><strong>{{ $row->member_user_name }}</strong> <span class="dg-mono" style="color:var(--dg-muted);">({{ $row->member_user_id }})</span></td>
                        <td>{{ $row->sponsor_name ?? '—' }}</td>
                        <td class="dg-mono">{{ $row->sponsor_id ?? '—' }}</td>
                        <td><span class="dg-badge dg-badge-info">Level {{ $row->level }}</span></td>
                        <td>{{ $row->registration_date?->format('d M Y') ?? '—' }}</td>
                        <td>{{ $row->member_activation_date ? \Illuminate\Support\Carbon::parse($row->member_activation_date)->format('d M Y') : 'Not activated' }}</td>
                        <td><span class="dg-badge {{ $row->status === 'Active' ? 'dg-badge-success' : 'dg-badge-warning' }}">{{ $row->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;color:var(--dg-muted);padding:20px;">No team members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $team->links() }}
</div>
@endsection
