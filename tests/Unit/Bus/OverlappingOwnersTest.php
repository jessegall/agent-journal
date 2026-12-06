<?php

declare(strict_types=1);

namespace Tests\Unit\Bus;

use App\Bus\Effects\EffectStack;
use App\Bus\EventUnit;
use App\Support\ActiveEventUnitRegistry;
use App\Support\Exceptions\OverlappingTransactionOwner;
use Illuminate\Database\DatabaseManager;
use Tests\TestCase;

/**
 * Only one connection's owner holds an event unit at a time on the shared transaction manager, and an execution's
 * units go with its scope, so an engine pass or the next request starts with none.
 */
final class OverlappingOwnersTest extends TestCase
{
    public function test_a_second_owner_on_another_connection_is_refused_while_a_unit_is_open(): void
    {
        $database = $this->app->make(DatabaseManager::class);
        $this->app->make('config')->set('database.connections.second', [...$database->connection()->getConfig(), 'name' => 'second']);
        $units = $this->app->make(ActiveEventUnitRegistry::class);
        $this->expectExceptionObject(OverlappingTransactionOwner::on('second', $database->getDefaultConnection()));

        try {
            $second = $database->connection('second');
            $units->within($database->connection(), fn () => $units->within($second, fn () => null, new EffectStack()), new EffectStack());
        } finally {
            $database->purge('second');
        }
    }

    public function test_a_second_owner_on_the_same_connection_is_refused_before_the_commit(): void
    {
        $connection = $this->app->make(DatabaseManager::class)->connection();
        $units = $this->app->make(ActiveEventUnitRegistry::class);
        $this->expectException(OverlappingTransactionOwner::class);

        $units->within($connection, fn () => $units->within($connection, fn () => null, new EffectStack()), new EffectStack());
    }

    public function test_an_owner_opened_after_the_commit_is_admitted_and_the_committed_unit_comes_back(): void
    {
        $connection = $this->app->make(DatabaseManager::class)->connection();
        $units = $this->app->make(ActiveEventUnitRegistry::class);

        $units->within($connection, function (EventUnit $unit) use ($units, $connection): void {
            $units->markCommitted($connection);
            $inner = $units->within($connection, fn (EventUnit $opened) => $opened, new EffectStack());

            $this->assertNotSame($unit, $inner);
            $this->assertSame($unit, $units->activeFor($connection)->get());
        }, new EffectStack());

        $this->assertTrue($units->activeFor($connection)->isEmpty());
    }

    public function test_the_next_scope_starts_with_no_unit_and_a_closed_owner_lets_another_open(): void
    {
        $database = $this->app->make(DatabaseManager::class);
        $units = $this->app->make(ActiveEventUnitRegistry::class);
        $units->within($database->connection(), function () use ($database): void {
            $this->app->forgetScopedInstances();
            $next = $this->app->make(ActiveEventUnitRegistry::class);

            $this->assertTrue($next->activeFor($database->connection())->isEmpty());
        }, new EffectStack());

        $this->assertTrue($units->activeFor($database->connection())->isEmpty());
    }
}
