<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\TurnStartService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Starts a committed turn reservation.
 */
final class StartReservedTurn implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $turnId) {}

    public function handle(TurnStartService $turns): void
    {
        $turns->startReserved($this->turnId);
    }
}
