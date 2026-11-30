<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Simtabi\Laranail\Ichava\Services\IchavaLogger;
use Simtabi\Laranail\Ichava\Services\IconRegistry;
use Simtabi\Laranail\Ichava\Support\Seeder\IchavaSeeder;
use Simtabi\Laranail\Ichava\Events\IconRegistrationEvent;
use Simtabi\Laranail\Ichava\Services\IchavaLifecycleManager;
use Simtabi\Laranail\Ichava\Listeners\AutoSeedIconsOnRegistration;

/*
 * The auto-seed listener used to read "cannot check the icon rows" as "this pack
 * has no icons yet" and go on to seed into the database it could not read. An
 * unreadable database is unavailable: the listener skips and says so.
 */
it('skips auto-seeding, with a warning, when the icon rows cannot be read', function (): void {
    config()->set('ichava.ichava-core.database.auto_seed', true);
    config()->set('ichava.ichava-core.database.enabled', true);
    config()->set('ichava.ichava-core.logging.enabled', true);

    // Migrations read as present, but the table the check queries is gone.
    $lifecycle = Mockery::mock(IchavaLifecycleManager::class);
    $lifecycle->shouldReceive('hasMigrations')->andReturn(true);
    Schema::drop('ichava_icons');

    $channel = Mockery::spy();
    Log::shouldReceive('channel')->andReturn($channel);

    $listener = new AutoSeedIconsOnRegistration(
        $lifecycle,
        new IchavaLogger,
        app(IchavaSeeder::class),
        app(IconRegistry::class),
    );

    // Not a migrate/seed command, which the listener skips on purpose.
    $argv = $_SERVER['argv'] ?? null;
    $_SERVER['argv'] = ['artisan', 'queue:work'];

    try {
        $listener->handle(IconRegistrationEvent::registered('test', 'ghost/pack', ['package_name' => 'ghost/pack'], 0.0));
    } finally {
        $_SERVER['argv'] = $argv;
    }

    $channel->shouldHaveReceived('warning')->with('Database unavailable, skipping auto-seed for: ghost/pack', Mockery::any())->once();
    $channel->shouldNotHaveReceived('info', ['Auto-seeding package: ghost/pack', Mockery::any()]);
});
