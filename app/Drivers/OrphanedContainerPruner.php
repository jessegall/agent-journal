<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Bus\Effects\SettleEffect;
use App\Drivers\Enums\PruneTrigger;
use App\Drivers\Routines\Actions\HandleListContainerCandidates;
use App\Drivers\Routines\Actions\HandlePruneContainerCandidate;
use App\Drivers\Routines\Actions\HandleVerifyDockerDaemon;
use App\Drivers\Routines\Actions\PruneContainerCandidate;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class OrphanedContainerPruner
{
    public function __construct(
        private HandleListContainerCandidates $list,
        private HandlePruneContainerCandidate $prune,
        private HandleVerifyDockerDaemon $verify,
        private SettleEffect $diagnostics,
    ) {}

    public function scan(PruneTrigger $scan, CarbonImmutable $now): void
    {
        $containers = $this->list->run();
        $verified = $this->verify->run();
        $cutoff = $now->subHour()->getTimestamp();

        foreach ($containers as $container) {
            try {
                $request = new PruneContainerCandidate($container, $scan, $cutoff, $verified);
                $this->prune->run($request);
            } catch (Throwable $failure) {
                $this->diagnostics->notify($failure);
            }
        }
    }
}
