@extends('layouts.app')
@section('title', 'User Details')
@section('breadcrumb', 'User Details')

@section('content')
<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">Create Member Account</h2>
            <p class="dg-card-subtitle">Generate a new DigiGrow ID under an existing sponsor</p>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.users.store') }}" class="dg-grid dg-grid-3" style="align-items:end;">
        @csrf
        <div class="dg-form-group" style="margin-bottom:0;">
            <label class="dg-label">Full Name</label>
            <input name="user_name" type="text" class="dg-input" required>
        </div>
        <div class="dg-form-group" style="margin-bottom:0;">
            <label class="dg-label">Email</label>
            <input name="email" type="email" class="dg-input" required>
        </div>
        <div class="dg-form-group" style="margin-bottom:0;">
            <label class="dg-label">Mobile Number</label>
            <input name="contact" type="text" class="dg-input" required>
        </div>
        <div class="dg-form-group" style="margin-bottom:0;">
            <label class="dg-label">Sponsor ID (Optional -> defaults to Admin Referral)</label>
            <input name="sponsor_id" type="text" class="dg-input dg-mono" placeholder="Sponsor ID (blank = admin)">
        </div>
        <div class="dg-form-group" style="margin-bottom:0;">
            <label class="dg-label">Initial Password</label>
            <input name="password" type="text" class="dg-input" value="" autocomplete="off" required>
        </div>
        <div>
            <button type="submit" class="dg-btn dg-btn-primary" style="width:100%;">Create Member</button>
        </div>
    </form>
</div>

<div class="dg-card">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">All Users ({{ $users->total() }} of {{ $totalCount }})</h2>
            <p class="dg-card-subtitle">Level Income and Rewards show earned totals, including pending amounts.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
                <input name="q" type="text" class="dg-input" value="{{ $search }}" placeholder="Search name, ID, email, contact, sponsor" style="width:240px;">
                <select name="status" class="dg-select" style="width:auto;">
                    <option value="">All Statuses</option>
                    <option value="Active" @selected($statusFilter === 'Active')>Active</option>
                    <option value="Pending" @selected($statusFilter === 'Pending')>Pending</option>
                    <option value="Suspended" @selected($statusFilter === 'Suspended')>Suspended</option>
                </select>
                @include('admin.partials.date-range')
                <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Filter</button>
                @if($from || $to)
                    <a href="{{ request()->fullUrlWithQuery(['from' => null, 'to' => null, 'page' => null]) }}" class="dg-filter-clear">Clear dates</a>
                @endif
            </form>
            <a href="{{ route('admin.users.export.pdf', request()->query()) }}" class="dg-btn dg-btn-secondary dg-btn-sm">PDF</a>
            <a href="{{ route('admin.users.export.excel', request()->query()) }}" class="dg-btn dg-btn-secondary dg-btn-sm">Excel (CSV)</a>
        </div>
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
                    <th>Contact / Email</th>
                    <th>E-Wallet</th>
                    <th>Level Income</th>
                    <th>Rewards</th>
                    <th>Reg / Act Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>{{ \App\Support\SerialNumber::for($users, $loop->index) }}</td>
                        <td><strong>{{ $u->user_name }}</strong></td>
                        <td class="dg-mono">{{ $u->user_id }}</td>
                        <td>{{ $u->sponsor_name ?? '—' }}</td>
                        <td class="dg-mono">{{ $u->sponsor_id ?? '—' }}</td>
                        <td>{{ $u->contact }}<br><span style="font-size:11.5px;color:var(--dg-muted);">{{ $u->email }}</span></td>
                        <td><strong>₹{{ number_format((float)$u->ewallet_balance, 2) }}</strong></td>
                        <td>₹{{ number_format((float)$u->level_income_total, 2) }}</td>
                        <td>₹{{ number_format((float)$u->rewards_total, 2) }}</td>
                        <td style="font-size:12px;">
                            Reg: {{ $u->registration_date?->format('d M Y') ?? '—' }}<br>
                            Act: {{ $u->activation_date?->format('d M Y') ?? '—' }}
                        </td>
                        <td>
                            <span class="dg-badge {{ $u->status === 'Active' ? 'dg-badge-success' : ($u->status === 'Suspended' ? 'dg-badge-danger' : 'dg-badge-warning') }}">{{ $u->status }}</span>
                        </td>
                        <td>
                            <div style="display:flex;flex-direction:column;gap:5px;min-width:155px;">
                                <a href="{{ route('admin.users.edit', $u) }}" class="dg-btn dg-btn-primary dg-btn-sm" style="width:100%;">Edit Details</a>
                                <form method="POST" action="{{ route('admin.users.reset-password', $u) }}" style="display:flex;gap:4px;">
                                    @csrf
                                    <input name="new_password" type="text" class="dg-input" value="" placeholder="New password" autocomplete="off" required style="padding:4px 7px;font-size:11.5px;">
                                    <button type="submit" class="dg-btn dg-btn-secondary dg-btn-sm">Reset</button>
                                </form>
                                @if(!$u->isAdmin())
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}">
                                        @csrf
                                        <button type="submit" class="dg-btn dg-btn-sm {{ $u->status === 'Suspended' ? 'dg-btn-success' : 'dg-btn-danger' }}" style="width:100%;">
                                            {{ $u->status === 'Suspended' ? 'Reactivate' : 'Suspend' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
@endsection
