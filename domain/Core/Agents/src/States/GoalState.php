<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Contracts\AssignmentWait;
use Domain\Core\Agents\Contracts\GoalItemSource;
use Domain\Core\Agents\Contracts\GoalList;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\GoalItem;
use Domain\Core\Agents\States\Behaviours\ForgetsRemindersAfterWork;
use Generator;
use Override;

/**
 * The base of the state of one kind of goal: it keeps an agent from stopping once, until the agent worked again.
 */
abstract class GoalState extends ActorState
{
    /**
     * The topic of the one reminder an agent gets about its goals when it wants to stop.
     */
    private const string STOP_TOPIC = 'goals';

    /**
     * The reminder keys of the goals that were named or open at the reminders shown since the agent last worked.
     *
     * @var list<string>
     */
    public array $reminded = [];

    public function __construct(
        private readonly GoalList $goals,
        private readonly AssignmentWait $waits,
        private readonly RequiredGoals $required,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        return [new ForgetsRemindersAfterWork($this)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->reminded === [];
    }

    /**
     * Whether a reminder this state gave covered the goal.
     */
    public function hasReminded(GoalItem $goal): bool
    {
        return in_array(self::keyOf($goal->record, $goal->isInTesting), $this->reminded, true);
    }

    /**
     * The key of a goal in the reminders shown: its record, with being in testing as a goal of its own.
     */
    public static function keyOf(RecordReference $record, bool $isInTesting): string
    {
        if ($isInTesting) {
            return "testing:{$record->toText()}";
        }

        return $record->toText();
    }

    /**
     * Lets the next stop be refused again.
     */
    public function forgetReminders(): void
    {
        $this->reminded = [];
    }

    // ----------[ Hooks ]----------

    /**
     * Names the one goal to go on with, unless a reminder covered it already or an agent it started is at work.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    final public function onStopRequested(HookCall $call): Generator
    {
        // A required goal comes first, so no reminder is spent while one is open.
        if (! $call->canHoldStop || $this->required->atStop($this->actorId, $call)->items !== []) {
            return;
        }

        $stop = $this->goals->atStop($this->actorId);

        if ($stop->lead->isEmpty()) {
            $stop = $stop->suggesting($this->itemSource(), $this->suggestion());
        }

        if (! $stop->isLedBy($this->itemSource())) {
            return;
        }

        foreach ($stop->lead as $lead) {
            if ($this->goals->isReminded($this->actorId, $lead)) {
                return;
            }

            if ($this->waits->hasWorkingChild($this->actorId)) {
                $this->passForWorkingChild();

                return;
            }

            $answer = StateResponse::refuseStop($stop->instructionFor($lead), new Some(self::STOP_TOPIC));
            $keys = $stop->keysWith($lead);

            yield $answer;
            yield new OnDelivery(fn (): array => $this->remember($keys), new Some($answer));
        }
    }

    // ----------[ Internals ]----------

    /**
     * Where the goals of the kind this state holds the agent to are read.
     *
     * @return class-string<GoalItemSource>
     */
    abstract protected function itemSource(): string;

    /**
     * A goal the agent may take when none it has leads; none for a kind that suggests nothing.
     *
     * @return Option<GoalItem>
     */
    protected function suggestion(): Option
    {
        return new None();
    }

    /**
     * Notes that a stop passed because an agent this one started is at work.
     */
    protected function passForWorkingChild(): void {}

    /**
     * Drops the keys of a goal that ended, so the state can leave.
     */
    protected function forgetGoal(RecordReference $record): void
    {
        $keys = [self::keyOf($record, isInTesting: false), self::keyOf($record, isInTesting: true)];

        $this->reminded = array_values(array_diff($this->reminded, $keys));
    }

    /**
     * Notes the goals a shown reminder covered.
     *
     * @param  list<string>  $keys
     * @return list<never>
     */
    private function remember(array $keys): array
    {
        $this->reminded = array_values(array_unique([...$this->reminded, ...$keys]));

        return [];
    }
}
