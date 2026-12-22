<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Queue for a connection instead of hitting the hosting limit of 20 new connections per second.
        $this->app->bind('db.connector.mysql', \App\Support\ThrottledMySqlConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Keep the Buy NFT card's live file current after every slot change (once it is committed).
        \App\Models\NftSlot::saved(fn () => \Illuminate\Support\Facades\DB::afterCommit(fn () => \App\Support\SlotStatus::publish()));

        //
    }
}
