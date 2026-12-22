# DigiGrow

A Laravel 12 web application for running a slot-based multi-level marketing (MLM) plan. It has a member panel, an admin panel, an internal e-wallet, a 21-level sponsor tree, and automatic income calculation.

Members buy numbered units, called "NFTs" in the app, from slots that open in sequence. These units are database records: the app does not use a blockchain or mint tokens.

> **Read before use.** In this plan, payouts to earlier buyers come from purchases by later buyers (see [Where payouts come from](#where-payouts-come-from)). Many countries restrict or ban plans that work this way. In India, the Prize Chits and Money Circulation Schemes (Banning) Act, 1978 and the Consumer Protection (Direct Selling) Rules, 2021 are relevant. This repository documents software. It is not an investment offer or a promise of returns. Get legal advice before operating it with real money.

## Contents

- [Plans and schemes](#plans-and-schemes)
- [Features](#features)
- [Tech stack](#tech-stack)
- [Installation](#installation)
- [Commands and scheduler](#commands-and-scheduler)
- [Project structure](#project-structure)
- [Tests](#tests)
- [Data and security](#data-and-security)

## Plans and schemes

The figures below are the defaults in the code. The settings marked † are stored in the database `settings` table.

| Setting | Default |
|---|---|
| Unit price † | ₹1,000 |
| Units per purchase † | 1 to 5, with no daily limit on purchases |
| Self bonus † | 10% |
| Level income | 21 levels, 6% in total |
| Withdrawal charge † | 5% |
| Minimum withdrawal | ₹1,000 |

### 1. Slot purchase and maturity plan

1. A member adds money to the e-wallet and buys units in an open slot.
2. When every unit in a slot is sold, the slot closes.
3. Units in slot **S** mature when slot **S + 3** sells out.
4. At maturity, the wallet is credited with the purchase amount plus the self bonus: ₹1,000 + ₹100 = **₹1,100 per unit**.

Maturity depends on later slots selling out, not on a fixed date. If slot S + 3 never sells out, slot S does not mature.

A new slot opens at 09:00 AM IST once the previous slot has sold out. An admin can also release slots manually.

### 2. Slot capacity schedule

Capacity rises by roughly 20% every three slots. The seeded schedule covers 90 slots:

| Slots | Units per slot | Slots | Units per slot | Slots | Units per slot |
|---|---|---|---|---|---|
| 1–3 | 10 | 31–33 | 76 | 61–63 | 494 |
| 4–6 | 12 | 34–36 | 92 | 64–66 | 593 |
| 7–9 | 15 | 37–39 | 112 | 67–69 | 712 |
| 10–12 | 18 | 40–42 | 135 | 70–72 | 855 |
| 13–15 | 23 | 43–45 | 162 | 73–75 | 1,026 |
| 16–18 | 28 | 46–48 | 195 | 76–78 | 1,232 |
| 19–21 | 35 | 49–51 | 234 | 79–81 | 1,479 |
| 22–24 | 42 | 52–54 | 285 | 82–84 | 1,775 |
| 25–27 | 52 | 55–57 | 342 | 85–87 | 2,130 |
| 28–30 | 63 | 58–60 | 411 | 88–90 | 2,556 |

### 3. Level income plan (21 levels)

Each purchase creates income for up to 21 sponsors above the buyer, as a percentage of the order amount. A level opens once the sponsor has enough active direct referrals:

| Level | Rate | Income per ₹1,000 unit | Active directs needed |
|---|---|---|---|
| 1 | 2.0% | ₹20 | 1 |
| 2 | 1.0% | ₹10 | 2 |
| 3 | 0.5% | ₹5 | 2 |
| 4 | 0.4% | ₹4 | 3 |
| 5 | 0.3% | ₹3 | 3 |
| 6 | 0.2% | ₹2 | 3 |
| 7 | 0.2% | ₹2 | 3 |
| 8–21 | 0.1% each | ₹1 each | 4 |

How it is paid:

- The number of active directs is checked when income is **paid**, not when it is earned.
- If the sponsor also bought a unit on the same IST date, the income is `Pending` and is paid when that unit matures.
- If not, the income is `Locked`. It attaches to the sponsor's next purchase and is paid when that purchase matures.
- Income for a level that is still closed at payout goes back to `Locked` and waits for the next purchase.
- Suspended members do not earn level income.

### 4. Direct team reward plan

Rewards are one-time payments based on the total purchases of a member's direct (level 1) referrals. Every milestone needs at least **5 active directs**.

| Direct business | Reward |
|---|---|
| ₹1 lakh | ₹800 |
| ₹5 lakh | ₹1,600 |
| ₹10 lakh | ₹2,500 |
| ₹25 lakh | ₹5,000 |
| ₹2 crore | ₹10,000 |
| ₹5 crore | ₹50,000 |
| ₹10 crore | ₹1,00,000 |

A reward is `Held` when earned and is paid with the member's next unit maturity.

### 5. Referral and activation rules

- Every member joins under a sponsor. The sponsor tree is stored up to 21 levels deep.
- New accounts are `Pending` and become `Active` on the first purchase.
- Only `Active` directs count towards level opening and rewards.

### 6. Wallet, deposits and withdrawals

- **Deposits:** by UPI, or USDT (BEP-20) converted at a set INR rate. An admin approves each deposit before it is credited.
- **Transfers:** members can send wallet balance to each other.
- **Withdrawals:** need approved KYC bank details. The full amount is debited on request, a 5% charge is deducted from the payout, and a rejected request is refunded in full.

### Worked example

A member buys 2 units in slot 5 for ₹2,000.

- Their level 1 sponsor earns 2% = ₹40, and their level 2 sponsor earns 1% = ₹20.
- When slot 8 sells out, the member is credited ₹2,000 + ₹200 = ₹2,200.
- Withdrawing the ₹2,200 costs a 5% charge of ₹110, so ₹2,090 reaches the bank.

### Where payouts come from

The application has no source of outside revenue. When slot S + 3 sells out, the app records its buyers as the contributors to the slot S payouts, and shows this in the Pay and Receive history. Payouts therefore depend on enough new purchases to fill larger and larger slots. If purchases slow down, later slots do not sell out and the most recent buyers are not paid.

## Features

**Member panel**
- Registration with sponsor lookup, login, and password reset by email OTP
- Dashboard with slot availability and a countdown to the next 09:00 AM opening
- Unit purchase, purchase history, level income, rewards and earning history
- Referral list and 21-level team view
- E-wallet, deposits, KYC, withdrawals and support tickets
- Installable as a progressive web app (PWA)

**Admin panel**
- Member management, with PDF and Excel export
- Review of deposits, KYC and withdrawals
- Slot release, price and plan settings
- Wallet adjustments, income and payout reports
- Mail settings, bulk email, bulk password reset and support replies

**Reliability**
- Purchases run in one database transaction with row locks and deadlock retry, which prevents overselling and double debits
- A buying queue spreads out the 09:00 AM rush
- A MySQL connection throttle suits shared hosting with low connection limits

## Tech stack

- PHP 8.2+ and Laravel 12
- MySQL or SQLite
- Blade, with Tailwind CSS 4 and Vite available for asset builds
- barryvdh/laravel-dompdf for PDFs and bacon/bacon-qr-code for QR codes
- PHPUnit 11

## Installation

You need PHP 8.2 or later and Composer.

```bash
git clone https://github.com/developer-ishrafilkhan/digigrow-laravel.git
cd digigrow-laravel
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

To use MySQL, set the `DB_*` values in `.env` before you migrate.

Seeding creates the plan settings, the reward milestones, the 90-slot schedule and one admin. **The admin password is random and is printed once in the terminal.** The login ID is `DGW2026000001`.

After the first login:

1. Replace the placeholder UPI ID, USDT address and QR codes under **Admin → Deposits**.
2. Enter your SMTP details under **Admin → Settings**.
3. Release the first slot under **Admin → Release NFT**. Automatic opening starts after that.

## Commands and scheduler

| Command | Purpose |
|---|---|
| `php artisan nft:open-daily-slot` | Opens the next slot if the previous one has sold out |
| `php artisan digigrow:import-csv {dir} --password=...` | Imports members and history from CSV exports into an empty database |
| `php artisan digigrow:reset-user-data` | **Deletes all members and their data**, keeping admin accounts |

In production, add this cron entry so that slots open at 09:00 AM IST:

```cron
* * * * * cd /path/to/digigrow-laravel && php artisan schedule:run >> /dev/null 2>&1
```

## Project structure

| Path | Contents |
|---|---|
| `app/Services/NftPurchaseService.php` | Purchase flow |
| `app/Services/SlotMaturityService.php` | Slot release, maturity and payouts |
| `app/Services/LevelIncomeService.php` | Level rates and opening rules |
| `app/Services/RewardService.php` | Direct team rewards |
| `app/Services/DepositWithdrawalService.php` | Deposits, KYC and withdrawals |
| `app/Services/WalletService.php` | Wallet ledger and transfers |
| `app/Support/` | Buying queue, live slot status and connection throttle |
| `database/seeders/` | Default settings, milestones, schedule and admin |
| `resources/views/` | Member, admin, auth and email pages |

## Tests

```bash
php artisan test
```

The tests use an in-memory SQLite database.

## Data and security

This repository contains no member data, production credentials or live payment details. Payment values in the code are placeholders, and people in the tests are fictional.

Keep `.env`, database dumps, CSV exports and uploads out of Git. The included `.gitignore` covers them.
