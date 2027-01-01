<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\WakeLine;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Commands\WithdrawAgentNotice\WithdrawAgentNoticeCommand;
use Domain\Core\Agents\Events\AgentAbilitiesSwitched;
use Domain\Core\Agents\Events\JournalErrorNoticed;
use Domain\Core\Agents\Events\JournalErrorsQuietEnded;
use Domain\Core\Agents\Jobs\EndJournalErrorsQuiet;
use Domain\Core\Agents\Support\JournalErrorTelling;
use Generator;
use Override;

/**
 * Tells the agent of new errors of the journal, at most once in ten minutes until it reads the system log.
 */
#[State(AgentActorType::class, 'agents.journal_errors', uniqueBy: new Some([]))]
final class JournalErrorsState extends ActorState
{
    /**
     * What the held notice is from.
     */
    public const string SOURCE = 'journal-errors';

    private const int QUIET_MINUTES = 10;

    /**
     * The tools that read the system log.
     */
    private const array LOG_TOOLS = ['system_log_index', 'system_log_read'];

    /**
     * Whether a user switched it off again.
     */
    public bool $isSwitchedOff = false;

    /**
     * How many errors came since the agent was last told or read the log.
     */
    public int $untoldCount = 0;

    /**
     * When the agent was last told; none before that, and once it read the log.
     *
     * @var Option<string>
     */
    public Option $toldAt;

    /**
     * Whether the end of the quiet time is queued.
     */
    public bool $isEndQueued = false;

    public function __construct(private readonly JournalErrorTelling $telling)
    {
        $this->toldAt = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isSwitchedOff;
    }

    // ----------[ Hooks ]----------

    /**
     * Starts afresh once the agent read the log: what was there counts as read.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, WithdrawAgentNoticeCommand>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if (! $call->toolName->filter(self::readsLog(...))->isDefined()) {
            return;
        }

        $this->untoldCount = 0;
        $this->toldAt = new None();
        $this->isEndQueued = false;

        yield new WithdrawAgentNoticeCommand($this->actorId, [self::SOURCE]);
    }

    // ----------[ Events ]----------

    /**
     * Counts the error, and tells the agent at once unless it was told a short while ago.
     *
     * @param  JournalErrorNoticed  $event
     * @return Generator<mixed, WakeLine|EndJournalErrorsQuiet>
     */
    #[ForActor('actorIds')]
    public function onJournalErrorNoticed(JournalErrorNoticed $event): Generator
    {
        if ($this->telling->isTelling()) {
            return;
        }

        $this->untoldCount++;

        foreach ($this->quietUntil() as $end) {
            yield from $this->queueEnd($end);

            return;
        }

        yield $this->tell();
    }

    /**
     * Tells of the errors that came while the agent heard nothing of them.
     *
     * @param  JournalErrorsQuietEnded  $event
     * @return Generator<mixed, WakeLine|EndJournalErrorsQuiet>
     */
    #[ForActor('actorId')]
    public function onJournalErrorsQuietEnded(JournalErrorsQuietEnded $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        $this->isEndQueued = false;

        if ($this->untoldCount === 0) {
            return;
        }

        foreach ($this->quietUntil() as $end) {
            yield from $this->queueEnd($end);

            return;
        }

        yield $this->tell();
    }

    /**
     * Leaves once the user switches it off.
     *
     * @param  AgentAbilitiesSwitched  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onAgentAbilitiesSwitched(AgentAbilitiesSwitched $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->isSwitchedOff = ! $event->hearsJournalErrors;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Tells the agent of what it was not told yet, and starts the quiet time.
     */
    private function tell(): WakeLine
    {
        $line = new WakeLine(self::SOURCE, trans_choice('agents.prompts.journal_errors', $this->untoldCount));

        $this->untoldCount = 0;
        $this->toldAt = new Some(CarbonImmutable::now()->toIso8601String());
        $this->isEndQueued = false;

        return $line;
    }

    /**
     * Until when the agent hears nothing more; none once that time passed or before it was told.
     *
     * @return Option<CarbonImmutable>
     */
    private function quietUntil(): Option
    {
        return $this->toldAt
            ->map(static fn (string $told): CarbonImmutable => CarbonImmutable::parse($told))
            ->map(static fn (CarbonImmutable $told): CarbonImmutable => $told->addMinutes(self::QUIET_MINUTES))
            ->filter(static fn (CarbonImmutable $end): bool => CarbonImmutable::now()->isBefore($end));
    }

    /**
     * Queues the end of the quiet time, once however many errors come in it.
     *
     * @param  CarbonImmutable  $end
     * @return Generator<mixed, EndJournalErrorsQuiet>
     */
    private function queueEnd(CarbonImmutable $end): Generator
    {
        if ($this->isEndQueued) {
            return;
        }

        $this->isEndQueued = true;

        yield new EndJournalErrorsQuiet($this->actorId)->delay($end);
    }

    /**
     * Whether the tool of this name reads the system log.
     */
    private static function readsLog(string $toolName): bool
    {
        return in_array(JournalTool::nameOf($toolName), self::LOG_TOOLS, true);
    }
}
