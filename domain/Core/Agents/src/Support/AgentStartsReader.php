<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use Domain\Core\Agents\Commands\ResumeTurnDelivery\ResumeTurnDeliveryCommand;
use Domain\Core\Agents\Data\AddAccountDialogData;
use Domain\Core\Agents\Data\AgentStartData;
use Domain\Core\Agents\Data\AgentStartFailureData;
use Domain\Core\Agents\Data\AgentStartsData;
use Domain\Core\Agents\Data\AgentStartStepData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartCause;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Illuminate\Support\Collection;

/**
 * Reads the starts of the agents of a chat as a page shows them.
 */
final readonly class AgentStartsReader
{
    public function __construct(private DriverRegistry $drivers) {}

    /**
     * The first starts in the inbox and those after an update that are not finished, with every start that failed; one
     * that finished stays with the others until all did. None when there is nothing to show.
     *
     * @param  string  $inboxId
     * @return Option<AgentStartsData>
     */
    public function startsIn(string $inboxId): Option
    {
        $starts = AgentStart::query()->inInbox($inboxId)->oldest('id')->get()->filter(self::isShown(...));
        $open = $starts->filter(self::isOpen(...));

        if ($open->isEmpty()) {
            return new None();
        }

        $shown = $starts->filter(static fn (AgentStart $start): bool => self::isOpen($start)
            || $start->updated_at?->gte($open->min('created_at')) === true);

        $agents = Agent::query()->forActorIds($shown->pluck('actor_id')->values()->all())->get()->keyBy('actor_id');
        $known = $shown->filter(static fn (AgentStart $start): bool => $agents->has($start->actor_id))->values();
        $isAlone = $known->count() === 1;

        $data = $known->map(
            fn (AgentStart $start): AgentStartData => $this->dataOf($start, $agents[$start->actor_id], $isAlone),
        );

        if ($data->isEmpty()) {
            return new None();
        }

        $title = self::titleOf($known, $data);
        $description = self::descriptionOf($known);

        $shownStarts = AgentStartsData::from([
            'title' => $title,
            'description' => $description,
            'starts' => $data->values()->all(),
        ]);

        return new Some($shownStarts);
    }

    /**
     * What the start of the agent for the inbox does now, for one that runs and does not read its message yet.
     *
     * @param  string  $actorId
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function lineOf(string $actorId, string $inboxId): Option
    {
        return AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Running)
            ->option()
            ->filterNot(self::isAt(?, StartStep::ReadPrompt))
            ->map(self::stepLineOf(...));
    }

    /**
     * Whether the agent could not start for the inbox and was not tried again since.
     */
    public function hasFailed(string $actorId, string $inboxId): bool
    {
        return AgentStart::query()
            ->forActorId($actorId)
            ->inInbox($inboxId)
            ->withStatus(AgentStartStatus::Failed)
            ->exists();
    }

    /**
     * The start as its chat shows it.
     */
    private function dataOf(AgentStart $start, Agent $agent, bool $isAlone): AgentStartData
    {
        $steps = $start->steps->toCollection()->map(
            AgentStartStepData::fromProgress(?, $agent->name),
        );

        $failure = $start->failure->map(self::failureOf(?, $start, $agent, $isAlone));

        return AgentStartData::from([
            'id' => $start->id,
            'name' => $agent->name,
            'mark' => $this->drivers->markOf($agent->driver),
            'status' => $start->status,
            'secondsRunning' => (int) $start->created_at?->diffInSeconds(),
            'line' => self::stepLineOf($start),
            'steps' => $steps->values()->all(),
            'failure' => $failure,
        ]);
    }

    /**
     * Why the start failed, with signing in again when that helps and trying again.
     */
    private static function failureOf(
        StartFailureData $failure,
        AgentStart $start,
        Agent $agent,
        bool $isAlone,
    ): AgentStartFailureData {
        $label = $isAlone
            ? __('agents.starts.try_again')
            : __('agents.starts.try_again_with', ['name' => $agent->name]);

        $tryAgain = TurnDelivery::query()
            ->forActorId($start->actor_id)
            ->inInbox($start->inbox_id)
            ->waiting()
            ->latest('id')
            ->option()
            ->map(static fn (TurnDelivery $delivery): PageActionData => PageActionData::ofCommand(
                $label,
                ResumeTurnDeliveryCommand::class,
                $delivery->id,
                ['version' => $delivery->version],
            ));

        $signIn = Option::when(
            $failure->isSignInNeeded,
            static fn (): PageActionData => AddAccountDialogData::signInAgainAction($agent->account_id),
        );

        return AgentStartFailureData::from([
            'reason' => $failure->reason,
            'output' => $failure->output,
            'actions' => [...$signIn, ...$tryAgain],
        ]);
    }

    /**
     * What the start does now in a few words, or what it could not do.
     */
    private static function stepLineOf(AgentStart $start): string
    {
        if ($start->status->is(AgentStartStatus::Finished)) {
            return __('agents.starts.ready');
        }

        $isFailed = $start->status->is(AgentStartStatus::Failed);
        $steps = $start->stepsThatAre($isFailed ? StartStepStatus::Failed : StartStepStatus::Running);
        $step = array_last($steps) ?? StartStep::StartDriver;

        if ($isFailed) {
            return __("agents.starts.failed.{$step->value}");
        }

        return __("agents.starts.doing.{$step->value}");
    }

    /**
     * The line above the starts.
     *
     * @param  Collection<int, AgentStart>  $starts
     * @param  Collection<int, AgentStartData>  $data
     * @return string
     */
    private static function titleOf(Collection $starts, Collection $data): string
    {
        $failed = $starts->filter(static fn (AgentStart $start): bool => $start->failure->isDefined())->count();

        if ($starts->count() > 1) {
            if ($failed === 0) {
                return __('agents.starts.title.several');
            }

            return trans_choice('agents.starts.title.several_failed', $failed, ['total' => $starts->count()]);
        }

        $key = match (true) {
            $failed > 0 => 'failed',
            self::isAt($starts->firstOrFail(), StartStep::ReadPrompt) => 'ready',
            default => 'preparing',
        };

        return __("agents.starts.title.{$key}", ['name' => $data->firstOrFail()->name]);
    }

    /**
     * What happens, for a user who waits, or why some of several agents could not start; none for one start that failed,
     * which says why itself.
     *
     * @param  Collection<int, AgentStart>  $starts
     * @return Option<string>
     */
    private static function descriptionOf(Collection $starts): Option
    {
        $failures = $starts->flatMap(static fn (AgentStart $start): array => [...$start->failure]);

        if ($starts->count() > 1 && $failures->isNotEmpty()) {
            $reasons = $failures->pluck('reason')->unique()->values()->all();
            $isAnyLeft = $failures->count() < $starts->count();

            return new Some(implode(' ', [
                ...$reasons,
                ...$isAnyLeft ? [__('agents.starts.description.others_go_on')] : [],
            ]));
        }

        $isUpdate = $starts->every(static fn (AgentStart $start): bool => $start->cause->is(StartCause::Update));

        if ($starts->count() > 1) {
            return new Some($isUpdate ? __('agents.starts.description.several_updated') : __('agents.starts.description.several'));
        }

        $start = $starts->firstOrFail();
        $name = Agent::query()->forActorId($start->actor_id)->firstOrFail()->name;

        return Option::when(
            $start->failure->isEmpty(),
            static fn (): string => __($isUpdate ? 'agents.starts.description.update' : 'agents.starts.description.first', [
                'name' => $name,
            ]),
        );
    }

    /**
     * Whether a chat shows the start under its messages: a later one is a line in the agent's bar, unless it failed.
     */
    private static function isShown(AgentStart $start): bool
    {
        return $start->cause->isNot(StartCause::Again) || $start->status->is(AgentStartStatus::Failed);
    }

    /**
     * Whether the agent does not answer yet.
     */
    private static function isOpen(AgentStart $start): bool
    {
        return $start->status->isNot(AgentStartStatus::Finished);
    }

    /**
     * Whether the start is at the step now.
     */
    private static function isAt(AgentStart $start, StartStep $step): bool
    {
        return in_array($step, $start->stepsThatAre(StartStepStatus::Running), true);
    }
}
