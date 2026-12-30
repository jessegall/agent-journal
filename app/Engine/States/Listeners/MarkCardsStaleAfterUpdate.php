<?php

declare(strict_types=1);

namespace App\Engine\States\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\States\Commands\MarkToolCardsStale\MarkToolCardsStaleCommand;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;

/**
 * Marks every tool card as stale after an update, so no card of the version before answers a tool.
 */
final readonly class MarkCardsStaleAfterUpdate
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Marks them after every update of the tables, also when no table had to change.
     */
    public function handle(MigrationsEnded|NoPendingMigrations $event): void
    {
        if ($event->method !== 'up') {
            return;
        }

        $this->commands->dispatch(new MarkToolCardsStaleCommand());
    }
}
