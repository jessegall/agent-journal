<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Data\HoldingProcessData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\AgentStartData;
use Domain\Chat\Data\AgentStartFailureData;
use Domain\Chat\Data\AgentStartHoldData;
use Domain\Chat\Data\AgentStartsData;
use Domain\Chat\Data\AgentStartStepData;
use Domain\Chat\Support\AgentPlaceReader;
use Domain\Chat\Support\PendingChangeReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Commands\TryRestartAgain\TryRestartAgainCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\AccountlessAgentData;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\Resources\TurnDeliveryResource;
use Domain\Core\Agents\TurnDeliveryFilters;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the agents that get ready for the first time in the chat, or could not start.
 *
 * @implements PageResolver<Option<AgentStartsData>>
 */
final readonly class AgentStartsDataResolver implements PageResolver
{
    public function __construct(
        private ConversationChat $chat,
        private AgentsApi $agents,
        private DriverRegistry $drivers,
        private PendingChangeReader $changes,
        private AgentPlaceReader $places,
        private ProcessReader $processes,
    ) {}

    /**
     * @return Option<AgentStartsData>
     */
    #[Override]
    public function resolve(): Option
    {
        $inboxId = $this->chat->recordId();

        $filters = AgentStartFilters::inInbox($inboxId)
            ->exceptCauseUnlessStatus(StartCause::Again, AgentStartStatus::Failed)
            ->overlappingStatuses(AgentStartStatus::Running, AgentStartStatus::Failed, AgentStartStatus::Abandoned);

        $starts = $this->agents->findAgentStarts($filters);

        if ($starts->isEmpty()) {
            return new None();
        }

        $actorIds = $starts->pluck('actorId')->values()->all();
        $agentFilters = AgentFilters::forActors($actorIds);
        $agents = $this->agents->findMany($agentFilters)->keyBy('actorId');

        $known = $starts->values()
            ->filter(static fn (AgentStartResource $start): bool => $agents->has($start->actorId))
            ->reject(fn (AgentStartResource $start): bool => $this->standsOnChange($start, $agents[$start->actorId]));

        if ($known->isEmpty()) {
            return new None();
        }

        $failed = $known->filter(static fn (AgentStartResource $start): bool => $start->failure->isDefined());
        $waiting = $this->waitingAmong($failed, $inboxId);
        $isAlone = $known->count() === 1;

        $data = $known->map(fn (AgentStartResource $start): AgentStartData => $this->dataOf(
            $start,
            $agents[$start->actorId],
            $isAlone,
            Option::fromValue($waiting->get($start->actorId)),
        ));

        $first = $known->firstOrFail();
        $name = $data->firstOrFail()->name;
        $title = self::titleOf($first, $name, $known->count(), $failed->count());
        $description = self::descriptionOf($known);

        $readyTitle = Option::when(
            $known->count() === 1 && $failed->isEmpty(),
            static fn (): string => __('agents.starts.title.ready', ['name' => $name]),
        );

        $waitsForPlace = $known->contains(static fn (AgentStartResource $start): bool => $start->waitsForPlace());

        $banner = AgentStartsData::from([
            'place' => $waitsForPlace ? $this->places->holders() : new None(),
            'title' => $title,
            'readyTitle' => $readyTitle,
            'description' => $description,
            'starts' => $data->values()->all(),
        ]);

        return new Some($banner);
    }

    /**
     * The delivery that waits for each agent whose start failed, by its actor.
     *
     * @param  Collection<int, AgentStartResource>  $failed
     * @param  string  $inboxId
     * @return Collection<string, TurnDeliveryResource>
     */
    private function waitingAmong(Collection $failed, string $inboxId): Collection
    {
        $actorIds = $failed->pluck('actorId')->values()->all();

        if ($actorIds === []) {
            return new Collection();
        }

        return $this->agents->findTurnDeliveries(TurnDeliveryFilters::newestWaitingIn($inboxId, $actorIds))
            ->keyBy('actorId');
    }

    /**
     * Whether the line of the change the start was to use says why it failed; not for a build, whose output it has no room
     * for.
     */
    private function standsOnChange(AgentStartResource $start, AgentContract $agent): bool
    {
        return $start->isSilentFailure() && $this->changes->changeOf($agent, $start->inboxId)->isDefined();
    }

    /**
     * The start with its steps and the actions available after a failure.
     *
     * @param  AgentStartResource  $start
     * @param  AgentContract  $agent
     * @param  bool  $isAlone
     * @param  Option<TurnDeliveryResource>  $waiting
     * @return AgentStartData
     */
    private function dataOf(
        AgentStartResource $start,
        AgentContract $agent,
        bool $isAlone,
        Option $waiting = new None(),
    ): AgentStartData {
        $steps = array_map(AgentStartStepData::fromProgress(?, $agent->name), $start->steps);
        $failure = $start->failure->map($this->failureOf(?, $agent, $isAlone, $waiting));

        return AgentStartData::from([
            'id' => $start->id,
            'name' => $agent->name,
            'mark' => $this->drivers->markOf($agent->driver),
            'status' => $start->status,
            'secondsRunning' => (int) $start->createdAt->diffInSeconds(),
            'line' => StartProgressData::lineOf($start->status, $start->steps),
            'steps' => $steps,
            'failure' => $failure,
            'wait' => StartProgressData::waitAmong($start->steps),
        ]);
    }

    /**
     * The failure with sign-in and retry actions when they are available.
     *
     * @param  StartFailureData  $failure
     * @param  AgentContract  $agent
     * @param  bool  $isAlone
     * @param  Option<TurnDeliveryResource>  $waiting
     * @return AgentStartFailureData
     */
    private function failureOf(
        StartFailureData $failure,
        AgentContract $agent,
        bool $isAlone,
        Option $waiting = new None(),
    ): AgentStartFailureData {
        if ($failure->isHeldByProcesses()) {
            return AgentStartFailureData::forStart($failure, [], $this->holdingOf($failure, $agent));
        }

        if ($isAlone) {
            $label = __('core.frontend.words.try_again');
        } else {
            $label = __('agents.starts.try_again_with', ['name' => $agent->name]);
        }

        $resend = $waiting->map(
            static fn (TurnDeliveryResource $delivery): PageActionData => PageActionData::ofCommand(
                $label,
                ResumeTurnDeliveryCommand::class,
                $delivery->id,
                ['version' => $delivery->version],
            ),
        );

        $startOver = Option::when(
            $failure->isDroppedOut,
            static fn (): PageActionData => PageActionData::ofCommand($label, TryRestartAgainCommand::class, $agent->id),
        );

        $tryAgain = $failure->isDroppedOut ? $startOver : $resend;

        $signIn = Option::when(
            $failure->isSignInNeeded,
            static fn (): PageActionData => AddAccountDialogData::signInAgainAction($agent->accountId),
        );

        $elsewhere = AccountlessAgentData::of($agent->id)
            ->map(static fn (AccountlessAgentData $accountless): array => $accountless->actions)
            ->getOrElse([]);

        return AgentStartFailureData::forStart($failure, [...$elsewhere, ...$signIn, ...$tryAgain]);
    }

    /**
     * The processes the start waits for that still run, each with its button to stop it.
     *
     * @param  StartFailureData  $failure
     * @param  AgentContract  $agent
     * @return list<AgentStartHoldData>
     */
    private function holdingOf(StartFailureData $failure, AgentContract $agent): array
    {
        $runningIds = array_column($this->processes->runningInBackgroundOf($agent->actorId), 'id');

        return collect($failure->holding)
            ->filter(static fn (HoldingProcessData $process): bool => in_array($process->processId, $runningIds, true))
            ->map(self::holdOf(...))
            ->values()
            ->all();
    }

    /**
     * One process the start waits for.
     */
    private static function holdOf(HoldingProcessData $process): AgentStartHoldData
    {
        $label = __('chat.command_card.stop');

        return AgentStartHoldData::from([
            'line' => __('agents.starts.waiting_for', ['name' => $process->name]),
            'stop' => PageActionData::ofCommand($label, StopProcessCommand::class, $process->processId),
        ]);
    }

    /**
     * The heading above the starts.
     */
    private static function titleOf(AgentStartResource $first, string $name, int $total, int $failed): string
    {
        if ($total > 1) {
            if ($failed === 0) {
                return __('agents.starts.title.several');
            }

            return trans_choice('agents.starts.title.several_failed', $failed, ['total' => $total]);
        }

        $key = match (true) {
            self::isHeld($first) => 'waiting',
            $failed > 0 => 'failed',
            self::isDone($first) => 'ready',
            default => 'preparing',
        };

        return __("agents.starts.title.{$key}", ['name' => $name]);
    }

    /**
     * Whether the start waits for processes.
     */
    private static function isHeld(AgentStartResource $start): bool
    {
        return $start->failure
            ->filter(static fn (StartFailureData $failure): bool => $failure->isHeldByProcesses())
            ->isDefined();
    }

    /**
     * Whether every step of the start is done.
     */
    private static function isDone(AgentStartResource $start): bool
    {
        return array_all(
            $start->steps,
            static fn (StartProgressData $progress): bool => $progress->status->is(StartStepStatus::Done),
        );
    }

    /**
     * Why one or more starts failed, or that an update brings new tools; nothing for an ordinary start.
     *
     * @param  Collection<int, AgentStartResource>  $starts
     * @return Option<string>
     */
    private static function descriptionOf(Collection $starts): Option
    {
        $failures = $starts->flatMap(static fn (AgentStartResource $start): array => [...$start->failure]);

        if ($starts->count() > 1 && $failures->isNotEmpty()) {
            $reasons = $failures->pluck('reason')->unique();

            if ($failures->count() < $starts->count()) {
                $reasons->push(__('agents.starts.description.others_go_on'));
            }

            return new Some($reasons->implode(' · '));
        }

        $isUpdate = $starts->every(
            static fn (AgentStartResource $start): bool => $start->cause->is(StartCause::Update),
        );

        return Option::when(
            $isUpdate && $failures->isEmpty(),
            static fn (): string => __('agents.starts.description.update'),
        );
    }
}
