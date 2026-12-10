<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use App\Deprecated\Processes\Events\ProcessRunAdmitted;
use App\Deprecated\Processes\Events\ProcessRunHeartbeatRecorded;
use App\Deprecated\Processes\Events\ProcessRunLost;
use App\Deprecated\Processes\Events\ProcessRunSpawned;
use App\Deprecated\Processes\Events\ProcessRunWatched;
use App\Deprecated\Processes\Events\RunOutcomeRecorded;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Carbon\CarbonImmutable;
use Domain\Chat\Commands\OpenProcessCard\OpenProcessCardCommand;
use Domain\Chat\Commands\PresentProcessCard\PresentProcessCardCommand;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Models\Chat;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\ChatResolver;
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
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

        #[Optional]
        private ChatResolver $chat,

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
        if ($this->chat->holdingRunCard($event->runId)->exists()) {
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
        $isHidden = $this->chat->holdingRunCard($event->runId)->exists() && ! $this->isShown($event->runId);
        $visibleAt = $this->run->acrossActors()->acrossProjects()->byId($event->runId)->resolve()->started_at?->addSeconds(self::QUICK_RUN_SECONDS_LIMIT);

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
        $card = $this->chat->holdingRunCard($runId)->resolve()->flatMap(static fn (Chat $chat) => $chat->processCardOf($runId));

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
