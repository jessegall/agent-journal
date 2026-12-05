<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\ProcessEvent;
use App\Processes\Events\ProcessRunAdmitted;
use App\Processes\Events\ProcessRunHeartbeatRecorded;
use App\Processes\Events\ProcessRunLost;
use App\Processes\Events\ProcessRunSpawned;
use App\Processes\Events\ProcessRunWatched;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Models\ProcessRun;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Models\ProcessCard;

#[InCommandTransaction]
final readonly class PresentProcessCard implements Listener
{
    public const int QUICK_RUN_SECONDS_LIMIT = 10;

    public function handleAdmission(ProcessRunAdmitted $event): void
    {
        ProcessCard::create($event->runId, $event->inboxAddress);
    }

    public function handleWatched(ProcessRunWatched $event): void
    {
        $this->present($event, RunPresentation::Starting);
    }

    public function handleSpawn(ProcessRunSpawned $event): void
    {
        $this->present($event, RunPresentation::Running);
    }

    public function handleHeartbeat(ProcessRunHeartbeatRecorded $event): void
    {
        $this->present($event, RunPresentation::Running);
    }

    public function handleLost(ProcessRunLost $event): void
    {
        $this->present($event, RunPresentation::Lost);
    }

    public function handleOutcome(RunOutcomeRecorded $event): void
    {
        $next = RunPresentation::ofResult($event->result);
        $this->present($event, $next);
    }

    private function present(
        ProcessRunWatched|ProcessRunSpawned|ProcessRunHeartbeatRecorded|ProcessRunLost|RunOutcomeRecorded $event,
        RunPresentation $next,
    ): void {
        $card = ProcessCard::findLockedForRun($event->runId);

        if ($card === null) {
            return;
        }

        $run = ProcessRun::findForAnyActor($event->runId);

        if ($this->isVisible($card, $run, $event)) {
            $card->present($run, $next);
        }
    }

    private function isVisible(ProcessCard $card, ProcessRun $run, ProcessEvent $event): bool
    {
        if ($event instanceof ProcessRunHeartbeatRecorded) {
            return ! $card->hasShown() && $run->started_at?->addSeconds(self::QUICK_RUN_SECONDS_LIMIT)->isPast() === true;
        }

        return $card->hasShown() || $event instanceof ProcessRunWatched;
    }
}
