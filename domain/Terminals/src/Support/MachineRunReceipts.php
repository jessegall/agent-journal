<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Data\MachinePreparationData;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Dto\MachineRunNotice;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Enums\MachinePreparationResult;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\MachineResource;
use Illuminate\Support\Collection;

/**
 * Matches a worker's running and stopped launchers to its own reservations.
 */
final readonly class MachineRunReceipts
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * The confirmed stops for this machine. A repeated confirmation returns the same run id.
     *
     * @param  MachineResource  $machine
     * @param  MachineReadingData  $reading
     * @return list<string>
     */
    public function confirmStops(MachineResource $machine, MachineReadingData $reading): array
    {
        $stopped = $reading->stoppedRunIds();

        // A machine reports every few seconds, mostly with nothing new.
        if ($stopped === []) {
            return [];
        }

        $runs = MachineAgent::query()->onMachine($machine->id)->whereIn('run_id', $stopped)->get();

        foreach ($runs as $run) {
            $run->markEnded();
        }

        return $runs->map(static fn (MachineAgent $run): string => $run->run_id)->values()->all();
    }

    /**
     * The launchers the worker must stop before taking new work.
     *
     * @param  MachineResource  $machine
     * @param  MachineReadingData  $reading
     * @return list<string>
     */
    public function stopsFor(MachineResource $machine, MachineReadingData $reading): array
    {
        $running = $reading->runningRunIds();
        $onMachine = MachineAgent::query()->onMachine($machine->id);

        $stillRunning = new Collection();

        if ($running !== []) {
            $stillRunning = (clone $onMachine)->whereIn('run_id', $running)->whereNotNull('ended_at')->pluck('run_id');
        }

        $wanted = $onMachine->where('state', MachineAgentState::Stopping)->oldest('id')->limit(100)->pluck('run_id');

        return $stillRunning->concat($wanted)->map(strval(...))->unique()->values()->all();
    }

    /**
     * The old launchers that need to send fresh snapshots before moving.
     *
     * @param  MachineResource  $machine
     * @return list<string>
     */
    public function snapshotRuns(MachineResource $machine): array
    {
        return MachineAgent::query()->onMachine($machine->id)->where('state', MachineAgentState::Moving)
            ->whereNotNull('move')->whereNull('ended_at')->oldest('id')->limit(100)->pluck('run_id')
            ->map(strval(...))->values()->all();
    }

    /**
     * Clears a past wait when a worker confirms its launcher is still there.
     */
    public function confirmReturns(MachineResource $machine, MachineReadingData $reading): void
    {
        $running = $reading->runningRunIds();

        if ($running === []) {
            return;
        }

        $runs = MachineAgent::query()->onMachine($machine->id)->usingRoom()
            ->whereIn('run_id', $running)->whereNotNull('wait_reported_at')->get();

        foreach ($runs as $run) {
            foreach (TerminalChat::findById($run->terminal_chat_id) as $chat) {
                $message = __('terminals.machines.run_returned');
                $key = 'machine-returned:'.$run->id;
                $notice = new MachineRunNotice($chat->agent_actor_id, $key, $message);

                $this->agents->holdNotice($notice);
            }

            $run->clearWait();
        }
    }

    /**
     * The run ids whose preparations were recorded or had arrived earlier.
     *
     * @param  MachineResource  $machine
     * @param  MachineReadingData  $reading
     * @return list<string>
     */
    public function preparationsOf(MachineResource $machine, MachineReadingData $reading): array
    {
        if ($reading->preparations === []) {
            return [];
        }

        $reports = collect($reading->preparations)->keyBy(static fn (MachinePreparationData $data): string => strtolower($data->runId));
        $runs = MachineAgent::query()->onMachine($machine->id)->whereIn('run_id', $reports->keys()->all())->get();

        foreach ($runs as $run) {
            $preparation = $reports->get($run->run_id);

            if ($run->recordPreparation($preparation) && $preparation->result->is(MachinePreparationResult::Failed)) {
                $this->noticeFailedPreparation($run);
            }
        }

        return $runs->map(static fn (MachineAgent $run): string => $run->run_id)->values()->all();
    }

    /**
     * Notifies the agent that the preparation command failed.
     */
    private function noticeFailedPreparation(MachineAgent $run): void
    {
        foreach (TerminalChat::findById($run->terminal_chat_id) as $chat) {
            $notice = new MachineRunNotice($chat->agent_actor_id, 'prepare-failed:'.$run->id, __('terminals.machines.prepare_failed'));

            $this->agents->holdNotice($notice);
        }
    }
}
