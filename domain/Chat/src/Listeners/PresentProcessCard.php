<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Events\ProcessRunAdmitted;
use App\Processes\Events\ProcessRunHeartbeatRecorded;
use App\Processes\Events\ProcessRunLost;
use App\Processes\Events\ProcessRunSpawned;
use App\Processes\Events\ProcessRunWatched;
use App\Processes\Events\RunOutcomeRecorded;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\ProcessCardResolver;

#[InCommandTransaction]
final readonly class PresentProcessCard implements Listener
{
    public const int QUICK_RUN_SECONDS_LIMIT = 10;

    public function __construct(
        #[Locked]
        private ProcessCardResolver $processCardResolver,
        #[Resolver]
        private ProcessRunResolver $processRunResolver,
    ) {}

    public function handle(ProcessRunAdmitted $event): void
    {
        ProcessCard::create($event->runId, $event->inboxAddress);
    }

    public function handleWatched(ProcessRunWatched $event): void
    {
        $this->present($event->runId, RunPresentation::Starting);
    }

    public function handleSpawn(ProcessRunSpawned $event): void
    {
        $this->presentIfShown($event->runId, RunPresentation::Running);
    }

    public function handleHeartbeat(ProcessRunHeartbeatRecorded $event): void
    {
        $foundCard = $this->processCardResolver->optionalById($event->runId)->resolve();

        if ($foundCard->isEmpty()) {
            return;
        }

        $card = $foundCard->get();

        if ($card->hasShown()) {
            return;
        }

        $run = $this->processRunResolver->forAnyoneWithId($event->runId)->one()->resolve();
        $visibleAt = $run->started_at?->addSeconds(self::QUICK_RUN_SECONDS_LIMIT);

        if ($visibleAt !== null && $visibleAt->isPast()) {
            $card->present($run, RunPresentation::Running);
        }
    }

    public function handleLost(ProcessRunLost $event): void
    {
        $this->presentIfShown($event->runId, RunPresentation::Lost);
    }

    public function handleOutcome(RunOutcomeRecorded $event): void
    {
        $next = RunPresentation::ofResult($event->result);
        $this->presentIfShown($event->runId, $next);
    }

    private function present(string $runId, RunPresentation $next): void
    {
        $found = $this->processCardResolver->optionalById($runId)->resolve();

        if ($found->isDefined()) {
            $card = $found->get();
            $this->presentRun($card, $next);
        }
    }

    private function presentIfShown(string $runId, RunPresentation $next): void
    {
        $card = $this->processCardResolver->optionalById($runId)->resolve();
        $shown = $card->filter(static fn (ProcessCard $found) => $found->hasShown());
        $shown->forAll(fn (ProcessCard $found) => $this->presentRun($found, $next));
    }

    private function presentRun(ProcessCard $card, RunPresentation $next): void
    {
        $run = $this->processRunResolver->forAnyoneWithId($card->id)->one()->resolve();
        $card->present($run, $next);
    }
}
