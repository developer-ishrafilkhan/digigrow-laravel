<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SettingsAndRewardsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_icons_and_service_worker_are_valid(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['scope']);
        $sizes = collect($manifest['icons'])->map(fn ($i) => $i['sizes'] . ':' . $i['purpose'])->all();
        $this->assertContains('192x192:any', $sizes);
        $this->assertContains('512x512:any', $sizes);
        $this->assertContains('512x512:maskable', $sizes);

        foreach ($manifest['icons'] as $icon) {
            $file = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($file);
            [$w, $h] = getimagesize($file);
            $this->assertSame($icon['sizes'], "{$w}x{$h}");
        }

        foreach (['sw.js', 'offline.html', 'favicon.ico', 'apple-touch-icon.png'] as $f) {
            $this->assertFileExists(public_path($f));
        }
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));

        // The service worker must never cache or intercept form posts.
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("if (req.method !== 'GET') return;", $sw);
    }

    public function test_login_and_app_pages_link_manifest_and_render_hidden_install_button(): void
    {
        $this->seed(SettingsAndRewardsSeeder::class);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('apple-touch-icon', false)
            ->assertSee('data-pwa-install hidden', false)
            ->assertSee('id="dg-ios-install"', false);

        $member = User::query()->create([
            'user_id' => 'DGW2026000002', 'user_name' => 'Member', 'email' => 'm@example.com',
            'contact' => '9999999999', 'password' => Hash::make('x'), 'role' => 'member', 'status' => 'Active',
        ]);

        $html = $this->actingAs($member)->get(route('user.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('rel="manifest"', $html);
        // Install button sits in the header, before the profile avatar.
        $header = substr($html, strpos($html, 'dg-topbar-right'));
        $this->assertLessThan(strpos($header, 'dg-topbar-avatar-link'), strpos($header, 'data-pwa-install'));
    }
}
