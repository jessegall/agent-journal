<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\ModelQuery;
use App\Engine\Drivers\Dto\BesideTask;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\ObservedHookCall;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use App\Engine\States\Enums\HookType;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * The turn of one run, the one it works on or else its last: whether it is open, which hook calls belong to it and what
 * the agent answered in it. A headless run is one turn; a terminal has one from a prompt until its stop.
 */
final readonly class RunTurn
{
    /**
     * The hook calls that show a turn of a terminal that runs already, whose prompt the journal never saw.
     *
     * @var list<HookType>
     */
    private const array TURN_EVENTS = [
        HookType::PromptSubmitted,
        HookType::ToolRequested,
        HookType::ToolFinished,
        HookType::NativeStarted,
        HookType::NativeStopped,
    ];

    /**
     * The tools that do work, so what an agent closes with after one is worth reading.
     */
    private const array WORK_TYPES = [
        ToolType::Read,
        ToolType::Web,
        ToolType::Write,
        ToolType::Shell,
        ToolType::Agent,
        ToolType::Other,
    ];

    private function __construct(private DriverRun $run) {}

    /**
     * The turn of the run.
     */
    public static function of(DriverRun $run): self
    {
        return new self($run);
    }

    /**
     * Whether a turn runs now: a headless run until it ends, and a terminal from a prompt until its stop.
     */
    public function isOpen(): bool
    {
        return $this->run->is_in_turn;
    }

    /**
     * Whether a turn runs after the hook call. Without the prompt of a terminal's turn, as after an update of the
     * journal, its first call that only a turn makes shows it.
     */
    public function isOpenAfter(ObservedHookCall $observed): bool
    {
        if (! $this->isOfTerminal()) {
            return $this->isOpen();
        }

        if ($this->run->is_stop_requested || $observed->endsTurn()) {
            return false;
        }

        $isWork = array_any(self::TURN_EVENTS, $observed->call->isOf(...));

        return $this->isOpen()
            || $observed->opensTurn()
            || ($isWork && $this->run->newestTurnBounds()->doesntExist());
    }

    /**
     * Whether the last turn never came to its stop and nobody stopped it, also asked once the run has ended.
     */
    public function isUnfinished(): bool
    {
        return ! $this->run->is_stop_requested && $this->newestBound()->filter(self::opensTurn(...))->isDefined();
    }

    /**
     * Whether the driver ended the turn and the journal let it, so only its last words were lost.
     */
    public function isEndedByDriver(): bool
    {
        return $this->newestBound()->filterNot(self::opensTurn(...))->isDefined();
    }

    /**
     * The turn the run is in: the run itself for a headless one; none for a terminal between two turns.
     *
     * @return Option<string>
     */
    public function id(): Option
    {
        if ($this->isOfTerminal()) {
            return $this->run->current_turn_id;
        }

        return new Some($this->run->id);
    }

    /**
     * The turn in hand, or else the one of the newest hook call; none when there is no call or it names none.
     *
     * @return Option<string>
     */
    public function lastId(): Option
    {
        return $this->run->current_turn_id->orElse($this->newestCallTurnId());
    }

    /**
     * The turn the hook call belongs to: the run itself for a headless run, a new turn for a session start that follows
     * no compaction, a resumed session or a call between turns, and the turn in hand for every other call. The end of a
     * session belongs to the turn before it, also when that is over.
     */
    public function idFor(HookCall $call, bool $isLate = false): string
    {
        if (! $this->isOfTerminal()) {
            return $this->run->id;
        }

        $isFreshSession = $call->isOf(HookType::SessionStarted) && ! $call->isAfterCompaction();
        $isNewTurn = $isFreshSession || $call->isOf(HookType::SessionResumed);

        if ($isNewTurn) {
            return (string) Str::ulid();
        }

        return $this->startedIdFor($call, $isLate)->getOrCall(static fn (): string => (string) Str::ulid());
    }

    /**
     * The prompt that started the newest turn, with what its driver sent; none when the journal saw none.
     *
     * @return Option<DriverRunHookCall>
     */
    public function newestPrompt(): Option
    {
        return $this->run->newestHookCalls()->prompts()->option();
    }

    /**
     * Why the journal refused the newest stop since the newest prompt; none when it refused none since.
     *
     * @return Option<string>
     */
    public function newestRefusal(): Option
    {
        return $this->refusedStops()->reorder('number', 'desc')->option()
            ->flatMap(static fn (DriverRunHookCall $stop): Option => $stop->asResource()->refusal);
    }

    /**
     * How many stops the journal refused since the newest prompt, or in all of a run it saw no prompt of.
     */
    public function refusedStopCount(): int
    {
        return $this->refusedStops()->count();
    }

    /**
     * The run's own allowed tool requests in the turn.
     *
     * @return ModelQuery<DriverRunHookCall>
     */
    public function deliveryRequests(): ModelQuery
    {
        $calls = $this->run->hookCalls();

        return $this->ownCallsOf($calls)->toolRequestsNewestFirst()->unrefused()
            ->whereIn('decision', [HookDecision::Allow, HookDecision::Neutral]);
    }

    /**
     * Whether the tool call with the id of the driver delivered to what the run works for.
     */
    public function hasDelivered(string $driverCallId): bool
    {
        return $this->deliveries()->withDriverCallIds([$driverCallId])->exists();
    }

    /**
     * Whether the agent answered in what the run works for with its tool in this turn.
     */
    public function hasAnswered(): bool
    {
        return $this->newestReply()->isDefined();
    }

    /**
     * Whether the agent answered in what the run works for with its tool, and did no other work since.
     */
    public function hasJustAnswered(): bool
    {
        return $this->newestReply()
            ->filter(fn (DriverRunHookCall $reply): bool => $this->firstWorkAfter($reply)->isEmpty())
            ->isDefined();
    }

    /**
     * What the agent wrote at each stop the journal refused after its newest answer and before any other work: words that
     * only close that answer.
     *
     * @return list<string>
     */
    public function wordsClosingReply(): array
    {
        foreach ($this->newestReply() as $reply) {
            $stops = $this->ownCallsAfter($reply)->refusedStops();

            foreach ($this->firstWorkAfter($reply) as $work) {
                $stops->where('number', '<', $work->number);
            }

            return $stops->get()
                ->flatMap(static fn (DriverRunHookCall $stop): array => [...$stop->asResource()->closingWords()])
                ->values()
                ->all();
        }

        return [];
    }

    /**
     * Whether a request of the turn to start a native child waits for one to start.
     */
    public function hasLaunchWaiting(): bool
    {
        return $this->awaitingNativeRequests()->exists();
    }

    /**
     * The request for a native child that waits for one to start; none when several wait, as nothing says which is
     * meant.
     *
     * @return Option<DriverRunHookCall>
     */
    public function onlyAwaitingNativeRequest(): Option
    {
        $waiting = $this->awaitingNativeRequests()->limit(2)->get();

        return Option::when($waiting->count() === 1, $waiting->first());
    }

    /**
     * Whether something the run's driver started itself, such as a monitor, went on when the last turn stopped. What ends
     * meanwhile starts a new turn, so this holds for as long as the agent rests.
     */
    public function hasTaskAtWork(): bool
    {
        return $this->tasksAtWork() !== [];
    }

    /**
     * What the run's driver ran beside the turn when the last one stopped.
     *
     * @return list<BesideTask>
     */
    public function tasksAtWork(): array
    {
        return $this->run->hookCalls()->turnBounds()->newestNumberFirst()->option()
            ->map(fn (DriverRunHookCall $call): array => $this->run->hooks()->tasksBesideTurn($call->payload))
            ->getOrElse([]);
    }

    /**
     * Whether the run is that of a terminal, which has a turn for each prompt.
     */
    private function isOfTerminal(): bool
    {
        return $this->run->type->is(DriverRunType::Terminal);
    }

    /**
     * The turn that was started before the call: the one in hand, or the last one for a late call, a compaction or the
     * end of a session; none between two turns.
     *
     * @param  HookCall  $call
     * @param  bool  $isLate
     * @return Option<string>
     */
    private function startedIdFor(HookCall $call, bool $isLate): Option
    {
        if ($isLate || $call->isOf(HookType::SessionEnded) || $call->isOfCompaction()) {
            return $this->lastId();
        }

        return $this->run->current_turn_id;
    }

    /**
     * The turn the newest hook call of the run belongs to; none when there is no call or it names none.
     *
     * @return Option<string>
     */
    private function newestCallTurnId(): Option
    {
        return $this->run->newestHookCalls()->select(['id', 'turn_id'])->option()
            ->flatMap(static fn (DriverRunHookCall $call): Option => $call->turn_id);
    }

    /**
     * The requests of the turn that delivered to what the run works for, the newest first.
     *
     * @return ModelQuery<DriverRunHookCall>
     */
    private function deliveries(): ModelQuery
    {
        return $this->deliveryRequests()->where('delivery_subject', $this->run->subject);
    }

    /**
     * The request of the tool the agent last answered with in the turn, in what the run works for.
     *
     * @return Option<DriverRunHookCall>
     */
    private function newestReply(): Option
    {
        return $this->deliveries()->option();
    }

    /**
     * The first call after the answer that is no part of it: other work, a look in the journal, a new prompt or a message
     * elsewhere.
     *
     * @param  DriverRunHookCall  $reply
     * @return Option<DriverRunHookCall>
     */
    private function firstWorkAfter(DriverRunHookCall $reply): Option
    {
        return $this->ownCallsAfter($reply)->beyondReplyIn($this->run->subject, self::WORK_TYPES)->option();
    }

    /**
     * The run's own calls in the turn after the given one, in their order.
     *
     * @param  DriverRunHookCall  $call
     * @return ModelQuery<DriverRunHookCall>
     */
    private function ownCallsAfter(DriverRunHookCall $call): ModelQuery
    {
        return $this->ownCallsOf($this->run->hookCallsAfter($call->number));
    }

    /**
     * The stops the journal refused since the newest prompt, or all of a run it saw no prompt of.
     *
     * @return ModelQuery<DriverRunHookCall>
     */
    private function refusedStops(): ModelQuery
    {
        return $this->newestPrompt()
            ->map(fn (DriverRunHookCall $prompt): ModelQuery => $this->ownCallsAfter($prompt)->refusedStops())
            ->getOrCall(fn (): ModelQuery => $this->run->refusedStops()->getQuery());
    }

    /**
     * Those of the calls that belong to the turn and to the run's own agent.
     *
     * @param  HasMany<DriverRunHookCall, DriverRun>  $calls
     * @return ModelQuery<DriverRunHookCall>
     */
    private function ownCallsOf(HasMany $calls): ModelQuery
    {
        $query = $calls->getQuery()->whereIn('turn_id', [...$this->id()]);

        if ($this->run->isObserved()) {
            return $query;
        }

        return $query->whereNull('native_key');
    }

    /**
     * The requests of the turn for a native child that wait for one to start.
     *
     * @return HasMany<DriverRunHookCall, DriverRun>
     */
    private function awaitingNativeRequests(): HasMany
    {
        return $this->run->awaitingNativeRequests()->whereIn('turn_id', [...$this->id()]);
    }

    /**
     * The newest prompt or stop of the run, without what its driver sent with it.
     *
     * @return Option<DriverRunHookCall>
     */
    private function newestBound(): Option
    {
        return $this->run->newestTurnBounds()->withoutPayload()->option();
    }

    /**
     * Whether the prompt or stop leaves a turn open: a prompt, or a stop the journal refused.
     */
    private static function opensTurn(DriverRunHookCall $bound): bool
    {
        return $bound->event === HookType::PromptSubmitted->value || $bound->refusal->isDefined();
    }
}
