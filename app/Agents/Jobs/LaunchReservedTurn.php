<?php

declare(strict_types=1);

namespace App\Agents\Jobs;

use App\Agents\TurnLaunchService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/** Reconciles and launches a committed turn reservation. */
final class LaunchReservedTurn implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(public readonly string $turnId) {}

    public function handle(TurnLaunchService $launches): void
    {
        $launches->launch($this->turnId);
    }
}
