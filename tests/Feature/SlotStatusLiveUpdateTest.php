<?php

namespace Tests\Feature;

use App\Models\NftSlot;
use App\Models\User;
use App\Support\SlotStatus;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class SlotStatusLiveUpdateTest extends TestCase
{
    use DatabaseMigrations;

    private function slot(int $number, int $available, string $status): NftSlot
    {
        return NftSlot::query()->create([
            'slot_number' => $number, 'slot_code' => str_pad((string) $number, 7, '0', STR_PAD_LEFT),
            'total_nfts' => 18, 'sold_nfts' => 18 - $available,
            'status' => $status, 'released_at' => now(), 'sold_out_at' => $available ? null : now(),
        ]);
    }

    private function published(): array
    {
        return json_decode(file_get_contents(SlotStatus::path()), true)['display'];
    }

    public function test_live_file_follows_every_slot_change(): void
    {
        $this->slot(10, 0, 'Sold Out');
        $slot = $this->slot(11, 18, 'Open');
        $this->assertSame([['slot' => 11, 'code' => '0000011', 'total' => 18, 'available' => 18, 'open' => true]], $this->published());

        $slot->update(['sold_nfts' => 13]);
        $this->assertSame(5, $this->published()[0]['available']);

        // Sold out: the latest slot stays on display with 0.
        $slot->update(['sold_nfts' => 18, 'status' => 'Sold Out']);
        $this->assertSame([11, 0, false], [$this->published()[0]['slot'], $this->published()[0]['available'], $this->published()[0]['open']]);
    }

    public function test_refresh_returns_the_latest_slot_even_when_it_is_sold_out(): void
    {
        $this->slot(10, 0, 'Sold Out');
        $this->slot(11, 0, 'Sold Out');

        $this->actingAs(User::query()->create([
            'user_id' => 'DGW2026000002', 'user_name' => 'Member', 'email' => 'member@example.com',
            'contact' => '9999999999', 'password' => 'x', 'role' => 'member', 'status' => 'Active',
        ]))->getJson(route('user.nft-availability'))
            ->assertOk()->assertJsonPath('slots', [])->assertJsonPath('display.0.slot', 11)->assertJsonPath('display.0.available', 0);
    }
}
