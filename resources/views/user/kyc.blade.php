@extends('layouts.app')
@section('title', 'KYC Bank Details')
@section('breadcrumb', 'Wallet Sell · KYC')

@section('content')
<div class="dg-card" style="max-width:660px;">
    <div class="dg-card-header">
        <div>
            <h2 class="dg-card-title">KYC Bank &amp; UPI Details</h2>
            <p class="dg-card-subtitle">Verified details are required before submitting bank withdrawal requests</p>
        </div>
        @if($kyc)
            <span class="dg-badge {{ $kyc->status === 'Success' ? 'dg-badge-success' : ($kyc->status === 'Rejected' ? 'dg-badge-danger' : 'dg-badge-warning') }}">
                {{ $kyc->status }}
            </span>
        @else
            <span class="dg-badge dg-badge-muted">Not Submitted</span>
        @endif
    </div>

    @if($kyc && $kyc->admin_remark)
        <div class="dg-alert dg-alert-info" style="margin-bottom:14px;">
            Admin Remark: <strong>{{ $kyc->admin_remark }}</strong>
        </div>
    @endif

    <form method="POST" action="{{ route('user.kyc.store') }}">
        @csrf
        <div class="dg-form-group">
            <label class="dg-label">Bank Name</label>
            <input name="bank_name" type="text" class="dg-input" value="{{ old('bank_name', $kyc?->bank_name) }}" required>
        </div>
        <div class="dg-form-group">
            <label class="dg-label">Account Holder Name</label>
            <input name="account_holder_name" type="text" class="dg-input" value="{{ old('account_holder_name', $kyc?->account_holder_name ?? $user->user_name) }}" required>
        </div>
        <div class="dg-form-group">
            <label class="dg-label">Account Number (9–18 digits)</label>
            <input name="account_number" type="text" class="dg-input dg-mono" value="{{ old('account_number', $kyc?->account_number) }}" required>
        </div>
        <div class="dg-form-group">
            <label class="dg-label">IFSC Code</label>
            <input name="ifsc_code" type="text" class="dg-input dg-mono" value="{{ old('ifsc_code', $kyc?->ifsc_code) }}" required>
        </div>
        <div class="dg-form-group">
            <label class="dg-label">UPI ID</label>
            <input name="upi_id" type="text" class="dg-input" value="{{ old('upi_id', $kyc?->upi_id) }}" required>
        </div>
        <button type="submit" class="dg-btn dg-btn-primary">Save Bank Details</button>
    </form>
</div>
@endsection
