<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\TransactionResultListener;
use App\Processes\Events\ProcessRunAdmitted;
use App\Processes\Events\ProcessRunHeartbeatRecorded;
use App\Processes\Events\ProcessRunLost;
use App\Processes\Events\ProcessRunSpawned;
use App\Processes\Events\ProcessRunWatched;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Carbon\CarbonImmutable;
use Domain\Chat\Commands\OpenProcessCard\OpenProcessCardCommand;
use Domain\Chat\Commands\PresentProcessCard\PresentProcessCardCommand;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\ChatResolver;
use Generator;
use PhpOption\Option;

#[InCommandTransaction]

final readonly class PresentProcessCard implements TransactionResultListener
{
    public const int QUICK_RUN_SECONDS_LIMIT = 10;

    /**
     * @param  ChatResolver<Option<Chat>>  $chat
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ChatResolver::HOLDING_RUN_CARD, 'runId')]
        private ChatResolver $chat,

        #[Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

    ) {}

    public function handle(ProcessRunAdmitted $event): OpenProcessCardCommand
    {
        return new OpenProcessCardCommand($event->runId, $event->inboxAddress);
    }

    /**
     * @return Generator<int, PresentProcessCardCommand, mixed, void>
     */
    public function handleWatched(ProcessRunWatched $event): Generator
    {
        if ($this->chat->exists()) {
            yield new PresentProcessCardCommand($event->runId, RunPresentation::Starting);
        }
    }

    /**
     * @return Generator<int, PresentProcessCardCommand, mixed, void>
     */
    public function handleSpawn(ProcessRunSpawned $event): Generator
    {
        if ($this->isShown($event->runId)) {
            yield new PresentProcessCardCommand($event->runId, RunPresentation::Running);
        }
    }

    /**
     * A run still unseen shows once it has run past the quick-run limit.
     *
     * @return Generator<int, PresentProcessCardCommand, mixed, void>
     */
    public function handleHeartbeat(ProcessRunHeartbeatRecorded $event): Generator
    {
        $isHidden = $this->chat->exists() && ! $this->isShown($event->runId);
        $visibleAt = $this->run->resolve()->started_at?->addSeconds(self::QUICK_RUN_SECONDS_LIMIT);

        $isDue = $isHidden && $this->isVisibleNow($visibleAt);

        if ($isDue) {
            yield new PresentProcessCardCommand($event->runId, RunPresentation::Running);
        }
    }

    /**
     * @return Generator<int, PresentProcessCardCommand, mixed, void>
     */
    public function handleLost(ProcessRunLost $event): Generator
    {
        if ($this->isShown($event->runId)) {
            yield new PresentProcessCardCommand($event->runId, RunPresentation::Lost);
        }
    }

    /**
     * @return Generator<int, PresentProcessCardCommand, mixed, void>
     */
    public function handleOutcome(RunOutcomeRecorded $event): Generator
    {
        $next = RunPresentation::ofResult($event->result);

        if ($this->isShown($event->runId)) {
            yield new PresentProcessCardCommand($event->runId, $next);
        }
    }

    private function isShown(string $runId): bool
    {
        $card = $this->chat->resolve()->flatMap(static fn (Chat $chat) => $chat->processCardOf($runId));

        return $card->filter(self::hasShown(...))->isDefined();
    }

    private static function hasShown(ProcessCard $card): bool
    {
        return $card->hasShown();
    }

    /** @phpstan-assert-if-true !=null $visibleAt */
    private function isVisibleNow(CarbonImmutable|null $visibleAt = null): bool
    {
        return $visibleAt !== null && $visibleAt->isPast();
    }
}
