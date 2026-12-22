@extends('layouts.app')
@section('title', 'Edit User')
@section('breadcrumb', 'Edit User')

@section('content')
<div style="margin-bottom:12px;">
    <a href="{{ route('admin.users') }}" class="dg-btn dg-btn-secondary dg-btn-sm">← Back to User Details</a>
</div>

<form method="POST" action="{{ route('admin.users.update', $member) }}" enctype="multipart/form-data">
    @csrf

    <div class="dg-card">
        <div class="dg-card-header">
            <div style="display:flex;gap:14px;align-items:center;">
                <img id="dg-edit-avatar" src="{{ $member->profile_image_url }}" alt="{{ $member->user_name }}" class="dg-profile-avatar-lg">
                <div>
                    <h2 class="dg-card-title">{{ $member->user_name }}</h2>
                    <p class="dg-card-subtitle">
                        <span class="dg-mono">{{ $member->user_id }}</span> ·
                        {{ $member->isAdmin() ? 'Administrator' : 'Member' }} ·
                        {{ $directCount }} direct referral(s)
                    </p>
                </div>
            </div>
            <span class="dg-badge {{ $member->status === 'Active' ? 'dg-badge-success' : ($member->status === 'Suspended' ? 'dg-badge-danger' : 'dg-badge-warning') }}">{{ $member->status }}</span>
        </div>

        <h3 class="dg-pay-box-title">Personal Details</h3>
        <div class="dg-grid dg-grid-3">
            <div class="dg-form-group">
                <label class="dg-label" for="user_name">Full Name</label>
                <input id="user_name" name="user_name" type="text" class="dg-input" value="{{ old('user_name', $member->user_name) }}" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="email">Email</label>
                <input id="email" name="email" type="email" class="dg-input" value="{{ old('email', $member->email) }}" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="contact">Mobile Number</label>
                <input id="contact" name="contact" type="text" class="dg-input" value="{{ old('contact', $member->contact) }}" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">DigiGrow ID</label>
                <input type="text" class="dg-input dg-mono" value="{{ $member->user_id }}" disabled>
                <div class="dg-pay-hint">Cannot be changed: all transactions are linked to it.</div>
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="status">Status</label>
                @if($member->isAdmin())
                    <input type="text" class="dg-input" value="{{ $member->status }}" disabled>
                    <div class="dg-pay-hint">The administrator account's status is fixed.</div>
                @else
                    <select id="status" name="status" class="dg-select">
                        @foreach(['Pending', 'Active', 'Suspended'] as $st)
                            <option value="{{ $st }}" @selected(old('status', $member->status) === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="new_password">New Password</label>
                <input id="new_password" name="new_password" type="text" class="dg-input" autocomplete="new-password" placeholder="Leave blank to keep current password">
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="registration_date">Registration Date</label>
                <input id="registration_date" name="registration_date" type="date" class="dg-input" value="{{ old('registration_date', $member->registration_date?->format('Y-m-d')) }}">
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="activation_date">Activation Date</label>
                <input id="activation_date" name="activation_date" type="date" class="dg-input" value="{{ old('activation_date', $member->activation_date?->format('Y-m-d')) }}">
                <div class="dg-pay-hint">Leave empty for "Not activated".</div>
            </div>
            <div class="dg-form-group">
                <label class="dg-label" for="profile_image">Profile Photo</label>
                <input id="profile_image" name="profile_image" type="file" class="dg-input" accept="image/png,image/jpeg,image/webp">
                <div class="dg-pay-hint">JPG, PNG or WEBP · up to 2 MB</div>
                @if($member->profile_image)
                    <label class="dg-pay-hint" style="display:flex;align-items:center;gap:6px;margin-top:6px;cursor:pointer;">
                        <input type="checkbox" name="remove_profile_image" value="1"> Remove current photo
                    </label>
                @endif
            </div>
        </div>
    </div>

    <div class="dg-card">
        <h3 class="dg-pay-box-title">Sponsor</h3>
        @if($member->isAdmin())
            <p class="dg-card-subtitle">The administrator account is the top of the tree and has no sponsor.</p>
        @else
            <div class="dg-grid dg-grid-2">
                <div class="dg-form-group">
                    <label class="dg-label" for="sponsor_id">Sponsor ID</label>
                    <input id="sponsor_id" name="sponsor_id" type="text" class="dg-input dg-mono" value="{{ old('sponsor_id', $member->sponsor_id) }}" data-member-lookup="edit-sponsor-name" placeholder="DGW...">
                    <div id="edit-sponsor-name" style="font-size:12px;font-weight:600;min-height:16px;"></div>
                </div>
                <div class="dg-form-group">
                    <label class="dg-label">Current Sponsor Name</label>
                    <input type="text" class="dg-input" value="{{ $member->sponsor_name ?? '—' }}" disabled>
                </div>
            </div>
            <div class="dg-pay-hint">
                Changing the sponsor moves this member and their whole team under the new sponsor, and rebuilds their team levels.
                Level income already earned stays with the people who earned it.
            </div>
        @endif
    </div>

    <div class="dg-card">
        <h3 class="dg-pay-box-title">KYC Bank Details</h3>
        @if($kyc)
            <p class="dg-card-subtitle" style="margin-bottom:12px;">KYC status: <span class="dg-badge {{ $kyc->status === 'Success' ? 'dg-badge-success' : ($kyc->status === 'Rejected' ? 'dg-badge-danger' : 'dg-badge-warning') }}">{{ $kyc->status }}</span> (approve or reject on the KYC page)</p>
            <div class="dg-grid dg-grid-3">
                <div class="dg-form-group">
                    <label class="dg-label" for="kyc_bank_name">Bank Name</label>
                    <input id="kyc_bank_name" name="kyc[bank_name]" type="text" class="dg-input" value="{{ old('kyc.bank_name', $kyc->bank_name) }}" required>
                </div>
                <div class="dg-form-group">
                    <label class="dg-label" for="kyc_holder">Account Holder Name</label>
                    <input id="kyc_holder" name="kyc[account_holder_name]" type="text" class="dg-input" value="{{ old('kyc.account_holder_name', $kyc->account_holder_name) }}" required>
                </div>
                <div class="dg-form-group">
                    <label class="dg-label" for="kyc_acc">Account Number</label>
                    <input id="kyc_acc" name="kyc[account_number]" type="text" class="dg-input dg-mono" value="{{ old('kyc.account_number', $kyc->account_number) }}" required>
                </div>
                <div class="dg-form-group">
                    <label class="dg-label" for="kyc_ifsc">IFSC Code</label>
                    <input id="kyc_ifsc" name="kyc[ifsc_code]" type="text" class="dg-input dg-mono" value="{{ old('kyc.ifsc_code', $kyc->ifsc_code) }}" required>
                </div>
                <div class="dg-form-group">
                    <label class="dg-label" for="kyc_upi">UPI ID</label>
                    <input id="kyc_upi" name="kyc[upi_id]" type="text" class="dg-input" value="{{ old('kyc.upi_id', $kyc->upi_id) }}" required>
                </div>
            </div>
        @else
            <p class="dg-card-subtitle">This member has not submitted KYC bank details yet.</p>
        @endif
    </div>

    <div class="dg-card">
        <h3 class="dg-pay-box-title">Balances (read only)</h3>
        <div class="dg-grid dg-grid-3">
            <div class="dg-stat-card">
                <div class="dg-stat-label">E-Wallet</div>
                <div class="dg-stat-value accent">₹{{ number_format((float) $member->ewallet_balance, 2) }}</div>
            </div>
            <div class="dg-stat-card">
                <div class="dg-stat-label">Level Income</div>
                <div class="dg-stat-value">₹{{ number_format((float) $member->level_income_total, 2) }}</div>
            </div>
            <div class="dg-stat-card">
                <div class="dg-stat-label">Rewards</div>
                <div class="dg-stat-value">₹{{ number_format((float) $member->rewards_total, 2) }}</div>
            </div>
        </div>
        <div class="dg-pay-hint">
            To add or deduct money, use <a href="{{ route('admin.ewallet') }}">E-Wallet &amp; Ledger → Credit / Debit Adjustment</a>, so every change has an audit note.
        </div>
    </div>

    <button type="submit" class="dg-btn dg-btn-primary">Save Changes</button>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var input = document.getElementById('profile_image');
    var img = document.getElementById('dg-edit-avatar');
    if (input && img) {
        input.addEventListener('change', function () {
            if (input.files && input.files[0]) { img.src = URL.createObjectURL(input.files[0]); }
        });
    }
})();
</script>
@endpush
