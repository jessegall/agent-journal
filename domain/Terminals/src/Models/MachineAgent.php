<?php

declare(strict_types=1);

namespace Domain\Terminals\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Machines\Contracts\MachineContract;
use Domain\Terminals\Data\MachineMoveData;
use Domain\Terminals\Data\MachinePreparationData;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Dto\MachineAgentWork;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Events\MachineRunChanged;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Resources\MachineAgentResource;
use Domain\Terminals\Support\MachineStartCheck;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * An agent assigned to a machine, from file preparation until its branch arrives home.
 *
 * @property string $id
 * @property string $machine_id
 * @property string $terminal_chat_id
 * @property string $project_id
 * @property string $run_id
 * @property string $source_run_id
 * @property ClearableOption<string> $start_commit
 * @property array<array-key, mixed> $start
 * @property MachineAgentState $state
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $outbound_bundle_id
 * @property ClearableOption<string> $return_bundle_id
 * @property ClearableOption<string> $ended_at
 * @property ClearableOption<string> $wait_reported_at
 * @property ClearableOption<MachinePreparationData> $preparation
 * @property ClearableOption<MachineMoveData> $move
 *
 * @method static \App\Engine\Domains\ModelQuery<static> afterId(\App\Engine\Options\Option<string> $after)
 * @method static \App\Engine\Domains\ModelQuery<static> forChat(string $terminalChatId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRun(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onMachine(string $machineId)
 * @method static \App\Engine\Domains\ModelQuery<static> onMachines(list<string> $machineIds)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> usingRoom()
 *
 * @mixin \Eloquent
 */
#[Table('machine_agents')]
final class MachineAgent extends RootModel
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => MachineAgentState::Preparing,
        'outbound_bundle_id' => Option::NONE,
        'return_bundle_id' => Option::NONE,
        'ended_at' => Option::NONE,
        'wait_reported_at' => Option::NONE,
        'move' => Option::NONE,
        'preparation' => Option::NONE,
    ];

    /**
     * The start data with the token of the run, which only its machine gets.
     *
     * @var list<string>
     */
    protected $hidden = ['start'];

    /**
     * The run's encrypted start data, optional starting commit and state.
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'start' => 'encrypted:array',
            'start_commit' => ClearableOption::class,
            'outbound_bundle_id' => ClearableOption::class,
            'return_bundle_id' => ClearableOption::class,
            'state' => MachineAgentState::class,
            'ended_at' => ClearableOption::class,
            'wait_reported_at' => ClearableOption::class,
            'move' => ClearableOption::asCast(MachineMoveData::class),
            'preparation' => ClearableOption::asCast(MachinePreparationData::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves a machine run before a copy of the project is ready for it.
     */
    public static function create(MachineContract $machine, TerminalChat $chat, MachineAgentWork $work): self
    {
        $agent = new self();

        $agent->machine_id = $machine->id;
        $agent->terminal_chat_id = $chat->id;
        $agent->project_id = $chat->project_id;
        $agent->run_id = $work->runId;
        $agent->source_run_id = $work->sourceRunId;
        $agent->outbound_bundle_id = $work->outboundBundleId;
        $agent->return_bundle_id = $work->returnBundleId;
        $agent->start = $work->start->toArray();

        foreach ($work->commit as $commit) {
            $agent->start_commit = $commit;
        }

        $agent->save();

        return $agent;
    }

    // ----------[ Mutations ]----------

    /**
     * Records the machine's confirmation that the driver started.
     */
    public function confirmStart(): void
    {
        $this->changeState(MachineAgentState::Running);
    }

    /**
     * Makes the start deliverable when the project's bundle is available.
     */
    public function offerStart(): void
    {
        $this->changeState(MachineAgentState::Ready);
    }

    /**
     * The run's source could not produce the requested copy.
     */
    public function refuseCopy(): void
    {
        $this->changeState(MachineAgentState::Refused);
    }

    /**
     * The owner's repository has the machine's returned branch.
     */
    public function branchArrived(): void
    {
        $this->changeState(MachineAgentState::ReadyToMerge);
    }

    /**
     * Keeps a request to stop until the machine confirms that the driver ended.
     */
    public function requestStop(): void
    {
        if ($this->move->isDefined()) {
            $this->move->clear();

            if ($this->ended_at->isDefined()) {
                $this->changeState(MachineAgentState::Stopped);

                return;
            }
        }

        if ($this->ended_at->isEmpty()) {
            $this->changeState(MachineAgentState::Stopping);
        }
    }

    /**
     * Keeps one move pending while the current launcher finishes its work.
     */
    public function requestMove(MachineMoveData $move, MachineContract $destination, TerminalChat $chat): void
    {
        new MachineStartCheck()->assertMayStart($destination, $chat->owner_id);

        $this->assertMovable();

        $this->move = $move->startingFrom($this->state);

        $this->changeState(MachineAgentState::Moving);
    }

    /**
     * Requests the stop once the verified snapshot is available.
     */
    public function stopForMove(MachineMoveData $move): void
    {
        $this->move = $move;

        $this->changeState(MachineAgentState::Stopping);
    }

    /**
     * Keeps a move that is not possible now, behind the moves that were not tried since.
     */
    public function postponeMove(): void
    {
        foreach ($this->move as $move) {
            $this->move = $move->refused();

            $this->touch();
        }
    }

    /**
     * Forgets that the pending move was not possible.
     */
    public function acceptMove(MachineContract $destination, TerminalChat $chat): void
    {
        new MachineStartCheck()->assertMayStart($destination, $chat->owner_id);

        foreach ($this->move as $move) {
            $this->move = $move->accepted();

            $this->save();
        }
    }

    /**
     * Gives up the pending move and gives the run back to its machine, or leaves it stopped once it ended.
     */
    public function endMove(): void
    {
        $previous = $this->move->get()->previousState;

        $this->move->clear();

        if ($this->ended_at->isDefined()) {
            $this->changeState(MachineAgentState::Stopped);

            return;
        }

        if ($this->state->is(MachineAgentState::Moving) || $this->state->is(MachineAgentState::Stopping)) {
            $this->changeState($previous);

            return;
        }

        $this->save();

        $this->refreshChat();
    }

    /**
     * Marks this source run after the same chat was bound to its destination.
     */
    public function finishMove(): void
    {
        $this->move->clear();

        $this->changeState(MachineAgentState::Stopped);
    }

    /**
     * Frees the run's place after its driver stopped.
     */
    public function markEnded(): void
    {
        if ($this->ended_at->isDefined()) {
            return;
        }

        $this->ended_at = now();

        if ($this->move->isDefined()) {
            $this->changeState(MachineAgentState::Moving);

            return;
        }

        if ($this->state->is(MachineAgentState::ReadyToMerge) || $this->state->is(MachineAgentState::Refused)) {
            $this->save();

            return;
        }

        $this->changeState(MachineAgentState::Stopped);
    }

    /**
     * Notes once that this run still waits after its machine fell quiet.
     */
    public function announceWait(): bool
    {
        if ($this->wait_reported_at->isDefined() || $this->ended_at->isDefined()) {
            return false;
        }

        $this->wait_reported_at = now();

        $this->save();

        return true;
    }

    /**
     * Allows a new wait notice after the worker returns.
     */
    public function clearWait(): void
    {
        if ($this->wait_reported_at->isDefined()) {
            $this->wait_reported_at->clear();

            $this->save();
        }
    }

    /**
     * Records the first preparation result for this copy.
     */
    public function recordPreparation(MachinePreparationData $preparation): bool
    {
        if ($this->preparation->isDefined()) {
            return false;
        }

        $this->preparation = $preparation;

        $this->save();

        $this->refreshChat();

        return true;
    }

    // ----------[ Getters ]----------

    /**
     * The run state visible to readers of the machine.
     */
    #[Override]
    public function asResource(): MachineAgentResource
    {
        return MachineAgentResource::from($this);
    }

    /**
     * The credentials and configuration for this run alone.
     */
    public function startData(): TerminalAgentStartData
    {
        return TerminalAgentStartData::from($this->start);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a move of an agent that ended, stops or already moves.
     */
    private function assertMovable(): void
    {
        if ($this->ended_at->isDefined() || $this->move->isDefined() || $this->state->is(MachineAgentState::Stopping)) {
            throw MachineStartRefused::cannotMove();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Saves the visible state and refreshes the chat it belongs to.
     */
    private function changeState(MachineAgentState $state): void
    {
        $this->state = $state;

        $this->save();

        $this->refreshChat();
    }

    /**
     * Makes the latest machine run details available in the chat.
     */
    private function refreshChat(): void
    {
        foreach (TerminalChat::findById($this->terminal_chat_id) as $chat) {
            $this->raise(new MachineRunChanged($chat->id, $chat->agent_actor_id, $chat->inbox_id));
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits results to runs assigned to one machine.
     *
     * @param  Builder<static>  $query
     * @param  string  $machineId
     */
    #[Scope]
    protected function onMachine(Builder $query, string $machineId): void
    {
        $query->where('machine_id', $machineId);
    }

    /**
     * Limits results to the reservations on any of the machines.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $machineIds
     */
    #[Scope]
    protected function onMachines(Builder $query, array $machineIds): void
    {
        $query->whereIn('machine_id', $machineIds);
    }

    /**
     * Limits results to runs that reserve a place until the machine is finished with them.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function usingRoom(Builder $query): void
    {
        $query->whereNull('ended_at')->whereNotIn('state', [MachineAgentState::Refused, MachineAgentState::Stopped]);
    }

    /**
     * Orders by id and keeps those after this one, or all while there is none.
     *
     * @param  Builder<self>  $query
     * @param  Option<string>  $after
     */
    #[Scope]
    protected function afterId(Builder $query, Option $after = new None()): void
    {
        foreach ($after as $id) {
            $query->where('id', '>', $id);
        }

        $query->orderBy('id');
    }

    /**
     * The starts of the chat on a machine.
     *
     * @param  Builder<self>  $query
     * @param  string  $terminalChatId
     */
    #[Scope]
    protected function forChat(Builder $query, string $terminalChatId): void
    {
        $query->where('terminal_chat_id', $terminalChatId);
    }

    /**
     * Limits results to the worker reservation of a driver run.
     *
     * @param  Builder<static>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function forRun(Builder $query, string $runId): void
    {
        $query->where('run_id', $runId);
    }
}
