@extends('layouts.app')
@section('title', 'My Profile')
@section('breadcrumb', 'My Profile')

@section('content')
<div class="dg-grid dg-grid-2">
    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">My Profile Details</h2>
                <p class="dg-card-subtitle">DigiGrow membership summary, avatar &amp; contact update</p>
            </div>
            <span class="dg-badge {{ $user->status === 'Active' ? 'dg-badge-success' : 'dg-badge-warning' }}">{{ $user->status }}</span>
        </div>

        <form method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data">
            @csrf
            <div class="dg-profile-avatar-box">
                <img id="dg-avatar-preview" src="{{ $user->profile_image_url }}" alt="{{ $user->user_name }}" class="dg-profile-avatar-lg">
                <div style="flex:1; min-width:0;">
                    <div style="font-weight:700; font-size:15px; color:var(--dg-text);">{{ $user->user_name }}</div>
                    <div class="dg-mono" style="font-size:12px; color:var(--dg-muted); margin-bottom:8px;">{{ $user->user_id }}</div>
                    <label class="dg-btn dg-btn-secondary dg-btn-sm" style="cursor:pointer;">
                        <input id="dg-avatar-input" type="file" name="profile_image" accept="image/png,image/jpeg,image/webp" style="display:none;">
                        Upload Profile Photo
                    </label>
                    @if($user->profile_image)
                        <label style="display:inline-flex; align-items:center; gap:6px; margin-left:10px; font-size:12px; color:var(--dg-danger); cursor:pointer;">
                            <input type="checkbox" name="remove_profile_image" value="1"> Remove photo
                        </label>
                    @endif
                    <div style="font-size:11.5px; color:var(--dg-muted); margin-top:6px;">JPG, PNG or WebP up to 2 MB. Shown in sidebar member details.</div>
                </div>
            </div>

            <div class="dg-form-group">
                <label class="dg-label">User ID</label>
                <input type="text" class="dg-input dg-mono" value="{{ $user->user_id }}" disabled>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">User Name</label>
                <input name="user_name" type="text" class="dg-input" value="{{ old('user_name', $user->user_name) }}" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Sponsor Details</label>
                <input type="text" class="dg-input" value="{{ $user->sponsor_name ?? '—' }} ({{ $user->sponsor_id ?? '—' }})" disabled>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Mobile Number</label>
                <input name="contact" type="text" class="dg-input" value="{{ old('contact', $user->contact) }}" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Email ID</label>
                <input type="text" class="dg-input" value="{{ $user->email }}" disabled>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Registration Date</label>
                <input type="text" class="dg-input" value="{{ $user->registration_date?->format('d M Y') ?? '—' }}" disabled>
            </div>
            <button type="submit" class="dg-btn dg-btn-primary">Save Profile</button>
        </form>
    </div>

    <div class="dg-card">
        <div class="dg-card-header">
            <div>
                <h2 class="dg-card-title">Change Password</h2>
                <p class="dg-card-subtitle">Update your DigiGrow sign-in password</p>
            </div>
        </div>

        <form method="POST" action="{{ route('user.profile.password') }}">
            @csrf
            <div class="dg-form-group">
                <label class="dg-label">Current Password</label>
                <input name="current_password" type="password" class="dg-input" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">New Password</label>
                <input name="password" type="password" class="dg-input" minlength="6" required>
            </div>
            <div class="dg-form-group">
                <label class="dg-label">Confirm New Password</label>
                <input name="password_confirmation" type="password" class="dg-input" minlength="6" required>
            </div>
            <button type="submit" class="dg-btn dg-btn-secondary">Update Password</button>
        </form>
    </div>
</div>
@endsection
