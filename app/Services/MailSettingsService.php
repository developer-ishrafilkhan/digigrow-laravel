<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

/**
 * SMTP settings managed from Admin → Settings, stored in the settings table.
 * The SMTP password is stored encrypted with the APP_KEY.
 */
class MailSettingsService
{
    public const KEYS = [
        'mail_host', 'mail_port', 'mail_encryption', 'mail_username',
        'mail_password', 'mail_from_address', 'mail_from_name',
    ];

    public function get(): array
    {
        $rows = Setting::query()->whereIn('key', self::KEYS)->pluck('value', 'key');

        $password = '';
        if (! empty($rows['mail_password'])) {
            try {
                $password = Crypt::decryptString($rows['mail_password']);
            } catch (\Throwable) {
                $password = '';
            }
        }

        return [
            'host' => (string) ($rows['mail_host'] ?? 'smtp.hostinger.com'),
            'port' => (int) ($rows['mail_port'] ?? 465),
            'encryption' => (string) ($rows['mail_encryption'] ?? 'ssl'),
            'username' => (string) ($rows['mail_username'] ?? ''),
            'password' => $password,
            'from_address' => (string) ($rows['mail_from_address'] ?? ''),
            'from_name' => (string) ($rows['mail_from_name'] ?? Setting::getValue('company_name', config('app.name'))),
        ];
    }

    public function save(array $data): void
    {
        Setting::setValue('mail_host', $data['host']);
        Setting::setValue('mail_port', (string) $data['port']);
        Setting::setValue('mail_encryption', $data['encryption']);
        Setting::setValue('mail_username', $data['username']);
        Setting::setValue('mail_from_address', $data['from_address']);
        Setting::setValue('mail_from_name', $data['from_name']);

        // Blank password field on the form means "keep the saved one".
        if (($data['password'] ?? '') !== '') {
            Setting::setValue('mail_password', Crypt::encryptString($data['password']));
        }
    }

    /** True when SMTP has the minimum needed to actually deliver mail. */
    public function isConfigured(): bool
    {
        $s = $this->get();

        return $s['host'] !== '' && $s['username'] !== '' && $s['password'] !== '' && $s['from_address'] !== '';
    }

    /** Point Laravel's mailer at the saved SMTP account for this request. */
    public function apply(): void
    {
        if (! $this->isConfigured()) {
            return;
        }

        $s = $this->get();

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => [
                'transport' => 'smtp',
                'scheme' => $s['encryption'] === 'ssl' ? 'smtps' : 'smtp',
                'host' => $s['host'],
                'port' => $s['port'],
                'username' => $s['username'],
                'password' => $s['password'],
                'timeout' => 30,
                'local_domain' => parse_url((string) config('app.url'), PHP_URL_HOST),
            ],
            'mail.from' => [
                'address' => $s['from_address'],
                'name' => $s['from_name'],
            ],
        ]);

        Mail::purge('smtp');
    }
}
