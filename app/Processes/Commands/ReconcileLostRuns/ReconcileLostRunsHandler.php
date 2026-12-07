<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReconcileLostRuns;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Processes\RunReconciler;
use Carbon\CarbonImmutable;

#[RunContext(CommandEntry::HostControl, 'process reconcile')]
final readonly class ReconcileLostRunsHandler implements CommandHandler
{
    public function __construct(private RunReconciler $reconciler) {}

    public function handle(ReconcileLostRunsCommand $command): int
    {
        return $this->reconciler->reconcile(CarbonImmutable::now());
    }
}
