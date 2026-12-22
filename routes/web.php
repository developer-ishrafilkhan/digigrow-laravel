<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminOperationsController;
use App\Http\Controllers\Admin\CommunicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\NftController;
use App\Http\Controllers\User\WalletController;
use Illuminate\Support\Facades\Route;

// Public & Authentication Routes
Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('user.dashboard');
    }

    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [\App\Http\Controllers\PasswordOtpController::class, 'showRequest'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordOtpController::class, 'sendOtp'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/forgot-password/verify', [\App\Http\Controllers\PasswordOtpController::class, 'showVerify'])->name('password.otp');
    Route::post('/forgot-password/verify', [\App\Http\Controllers\PasswordOtpController::class, 'verify'])->middleware('throttle:10,1')->name('password.otp.verify');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Public Sponsor/Member ID lookup API (used by Register & E-Wallet P2P recipient check)
Route::get('/api/member/{userId}', [AuthController::class, 'lookupMember'])->name('api.member.lookup');

// Place in the 09:00 AM buying line. Outside the "web" group on purpose: no session, so no database connection.
// The address is signed for one member, so nobody can take places for others.
Route::get('/nft/queue', [NftController::class, 'queue'])->withoutMiddleware('web')->name('nft.queue');

// Authenticated Member Panel (accessible to both members and admin inspecting member view)
Route::middleware('auth')->group(function () {
    Route::get('/welcome', [AuthController::class, 'registerSuccess'])->name('register.success');
    Route::get('/dashboard', [DashboardController::class, 'overview'])->name('user.dashboard');
    Route::get('/profile', [DashboardController::class, 'profile'])->name('user.profile');
    Route::post('/profile', [DashboardController::class, 'updateProfile'])->name('user.profile.update');
    Route::post('/profile/password', [DashboardController::class, 'updatePassword'])->name('user.profile.password');

    Route::get('/deposits', [WalletController::class, 'deposits'])->name('user.deposits');
    Route::post('/deposits', [WalletController::class, 'storeDeposit'])->name('user.deposits.store');

    Route::get('/e-wallet', [WalletController::class, 'ewallet'])->name('user.ewallet');
    Route::post('/e-wallet/transfer', [WalletController::class, 'transfer'])->name('user.ewallet.transfer');

    Route::get('/total-earning-history', [DashboardController::class, 'totalEarningHistory'])->name('user.earning-history');

    Route::get('/team/referrals', [DashboardController::class, 'myReferrals'])->name('user.referrals');
    Route::get('/team/levels', [DashboardController::class, 'teamLevel'])->name('user.team-level');

    Route::get('/nft/buy', [NftController::class, 'buyNft'])->name('user.buy-nft');
    Route::post('/nft/buy', [NftController::class, 'storeBuyNft'])->name('user.buy-nft.store');
    Route::get('/nft/availability', [NftController::class, 'availability'])->name('user.nft-availability');
    Route::get('/nft/history', [NftController::class, 'buyNftHistory'])->name('user.nft-history');

    Route::get('/level-income', [NftController::class, 'levelIncome'])->name('user.level-income');
    Route::get('/rewards', [DashboardController::class, 'rewards'])->name('user.rewards');

    Route::get('/wallet-sell/kyc', [WalletController::class, 'kyc'])->name('user.kyc');
    Route::post('/wallet-sell/kyc', [WalletController::class, 'storeKyc'])->name('user.kyc.store');
    Route::get('/wallet-sell/withdrawal', [WalletController::class, 'withdrawal'])->name('user.withdrawal');
    Route::post('/wallet-sell/withdrawal', [WalletController::class, 'storeWithdrawal'])->name('user.withdrawal.store');

    Route::get('/payments/receive', [DashboardController::class, 'receiveHistory'])->name('user.receive');
    Route::get('/payments/pay', [DashboardController::class, 'payHistory'])->name('user.pay');

    Route::get('/support', [DashboardController::class, 'support'])->name('user.support');
    Route::post('/support', [DashboardController::class, 'storeTicket'])->name('user.support.store');
});

// Admin Panel (requires role = 'admin')
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'overview'])->name('dashboard');

    Route::get('/e-wallet', [AdminOperationsController::class, 'ewallet'])->name('ewallet');
    Route::post('/e-wallet/adjust', [AdminOperationsController::class, 'adjustWallet'])->name('ewallet.adjust');

    Route::get('/total-earning-history', [AdminDashboardController::class, 'totalEarningHistory'])->name('earning-history');

    Route::get('/kyc', [AdminOperationsController::class, 'kyc'])->name('kyc');
    Route::post('/kyc/{kyc}/review', [AdminOperationsController::class, 'reviewKyc'])->name('kyc.review');

    Route::get('/withdrawals', [AdminOperationsController::class, 'withdrawals'])->name('withdrawals');
    Route::post('/withdrawals/{withdrawal}/review', [AdminOperationsController::class, 'reviewWithdrawal'])->name('withdrawals.review');

    Route::get('/deposits', [AdminOperationsController::class, 'deposits'])->name('deposits');
    Route::post('/deposits/{deposit}/review', [AdminOperationsController::class, 'reviewDeposit'])->name('deposits.review');
    Route::post('/deposits/payment-details', [AdminOperationsController::class, 'updatePaymentDetails'])->name('deposits.payment-details');

    Route::get('/referrals', [AdminDashboardController::class, 'referrals'])->name('referrals');
    Route::get('/team-level', [AdminDashboardController::class, 'teamLevel'])->name('team-level');

    Route::get('/users', [AdminDashboardController::class, 'users'])->name('users');
    Route::post('/users', [AdminDashboardController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{member}/edit', [AdminDashboardController::class, 'editUser'])->name('users.edit');
    Route::post('/users/{member}/edit', [AdminDashboardController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{member}/reset-password', [AdminDashboardController::class, 'resetPassword'])->name('users.reset-password');
    Route::post('/users/{member}/toggle-status', [AdminDashboardController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::get('/users/export/pdf', [AdminDashboardController::class, 'exportUsersPdf'])->name('users.export.pdf');
    Route::get('/users/export/excel', [AdminDashboardController::class, 'exportUsersExcel'])->name('users.export.excel');

    Route::get('/nft/buy', [AdminOperationsController::class, 'buyNft'])->name('buy-nft');
    Route::post('/nft/buy', [AdminOperationsController::class, 'storeBuyNft'])->name('buy-nft.store');
    Route::get('/nft/history', [AdminOperationsController::class, 'buyNftHistory'])->name('nft-history');

    Route::get('/nft/release', [AdminOperationsController::class, 'releaseNft'])->name('release-nft');
    Route::post('/nft/release', [AdminOperationsController::class, 'storeReleaseNft'])->name('release-nft.store');

    Route::get('/nft/manage', [AdminOperationsController::class, 'manageNft'])->name('manage-nft');
    Route::post('/nft/manage', [AdminOperationsController::class, 'updateManageNft'])->name('manage-nft.update');
    Route::post('/nft/manage/sync-timer', [AdminOperationsController::class, 'syncTimer'])->name('manage-nft.sync-timer');

    Route::get('/level-income', [AdminDashboardController::class, 'levelIncome'])->name('level-income');
    Route::get('/rewards', [AdminDashboardController::class, 'rewards'])->name('rewards');
    Route::get('/payments/receive', [AdminDashboardController::class, 'receiveHistory'])->name('receive');
    Route::get('/payments/pay', [AdminDashboardController::class, 'payHistory'])->name('pay');

    Route::get('/support', [AdminDashboardController::class, 'support'])->name('support');
    Route::post('/support/{ticket}/reply', [AdminDashboardController::class, 'replyTicket'])->name('support.reply');

    Route::get('/bulk-email', [CommunicationController::class, 'bulkEmail'])->name('bulk-email');
    Route::post('/bulk-email/send', [CommunicationController::class, 'bulkEmailChunk'])->name('bulk-email.send');

    Route::get('/settings', [CommunicationController::class, 'settings'])->name('settings');
    Route::post('/settings/mail', [CommunicationController::class, 'updateMailSettings'])->name('settings.mail');
    Route::post('/settings/mail/test', [CommunicationController::class, 'testMail'])->name('settings.mail.test');
    Route::post('/settings/password-reset', [CommunicationController::class, 'passwordResetChunk'])->name('settings.password-reset');
    Route::post('/settings/password-reset/finished', [CommunicationController::class, 'passwordResetFinished'])->name('settings.password-reset.finished');
});
