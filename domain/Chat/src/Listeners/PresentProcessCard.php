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
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\ProcessCardResolver;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

// ----------[ Attributes ]----------

#[InCommandTransaction]

final readonly class PresentProcessCard implements Listener
{
    public const int QUICK_RUN_SECONDS_LIMIT = 10;

    /**
     * @param  ProcessCardResolver<Option<ProcessCard>>  $card
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('runId'), Lock]
        private ProcessCardResolver $card,

        #[Bind]
        private ProcessRunResolver $run,

    ) {}

    public function handle(ProcessRunAdmitted $event): void
    {
        ProcessCard::create($event->runId, $event->inboxAddress);
    }

    public function handleWatched(ProcessRunWatched $event): void
    {
        $this->present(RunPresentation::Starting);
    }

    public function handleSpawn(ProcessRunSpawned $event): void
    {
        $this->presentIfShown(RunPresentation::Running);
    }

    public function handleHeartbeat(ProcessRunHeartbeatRecorded $event): void
    {
        $foundCard = $this->card->resolve();

        if ($foundCard->isEmpty()) {
            return;
        }

        $card = $foundCard->get();

        if ($card->hasShown()) {
            return;
        }

        $this->presentRunningProcess($card);
    }

    public function handleLost(ProcessRunLost $event): void
    {
        $this->presentIfShown(RunPresentation::Lost);
    }

    public function handleOutcome(RunOutcomeRecorded $event): void
    {
        $next = RunPresentation::ofResult($event->result);
        $this->presentIfShown($next);
    }

    private function present(RunPresentation $next): void
    {
        $found = $this->card->resolve();

        if ($found->isDefined()) {
            $card = $found->get();
            $this->presentRun($card, $next);
        }
    }

    private function presentIfShown(RunPresentation $next): void
    {
        $card = $this->card->resolve();
        $shown = $card->filter(static fn (ProcessCard $found) => $found->hasShown());
        $shown->forAll(fn (ProcessCard $found) => $this->presentRun($found, $next));
    }

    private function presentRun(ProcessCard $card, RunPresentation $next): void
    {
        $card->present($this->run->resolve(), $next);
    }

    private function presentRunningProcess(ProcessCard $card): void
    {
        $run = $this->run->resolve();
        $visibleAt = $run->started_at?->addSeconds(self::QUICK_RUN_SECONDS_LIMIT);

        if ($this->isVisibleNow($visibleAt)) {
            $card->present($run, RunPresentation::Running);
        }
    }

    /** @phpstan-assert-if-true !=null $visibleAt */
    private function isVisibleNow(CarbonImmutable|null $visibleAt = null): bool
    {
        return $visibleAt !== null && $visibleAt->isPast();
    }
}
