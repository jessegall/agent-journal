<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Enums\StateTone;
use Domain\Machines\Data\MachinePresenceData;
use Domain\Machines\Data\MachineStatusData;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Carbon;

/**
 * What is up of a machine now, for each of its rights.
 */
#[Scoped]
final readonly class MachineStatuses
{
    /**
     * The presence of the machine, with what an update it refused asks of its owner.
     */
    public function of(Machine $machine): MachinePresenceData
    {
        $updateNotice = $machine->update_refused->map(static fn (): string => __('machines.cannot_update'));

        return MachinePresenceData::from([
            'id' => $machine->id,
            'hostsAgents' => $this->hostsAgentsOf($machine),
            'runsProcesses' => $this->runsProcessesOf($machine),
            'updateNotice' => $updateNotice,
        ]);
    }

    /**
     * What the old worker last said; none without the right Hosts agents.
     *
     * @return Option<MachineStatusData>
     */
    private function hostsAgentsOf(Machine $machine): Option
    {
        if ($machine->key_digest->isEmpty()) {
            return new None();
        }

        $status = $machine->status();

        $tone = match ($status) {
            MachineStatus::Online => StateTone::Good,
            MachineStatus::Duplicate => StateTone::Warn,
            MachineStatus::Offline => StateTone::Quiet,
        };

        return new Some($this->statusOf($status->label(), $tone));
    }

    /**
     * What the connection service last said, which holds only while it is heard; none without the right Runs processes.
     *
     * @return Option<MachineStatusData>
     */
    private function runsProcessesOf(Machine $machine): Option
    {
        if ($machine->process_key_digest->isEmpty()) {
            return new None();
        }

        if ($machine->isKnockedTwice()) {
            return new Some($this->statusOf(__('machines.duplicate'), StateTone::Warn));
        }

        if ($machine->isConnectedNow()) {
            return new Some($this->statusOf(
                __('machines.online'),
                StateTone::Good,
                $machine->connected_at->map(self::moment(...)),
                $machine->connected_from->map(static fn (string $from): string => $from),
            ));
        }

        if ($machine->isConnectedToService()) {
            $heard = MachineKeys::kept()
                ->flatMap(static fn (MachineKeys $keys): Option => $keys->lastHeard())
                ->map(static fn (Carbon $time): string => $time->toIso8601String());

            return new Some($this->statusOf(__('machines.last_seen'), StateTone::Quiet, $heard));
        }

        $gone = $machine->gone_at->map(self::moment(...));

        return new Some($this->statusOf(__('machines.offline'), StateTone::Quiet, $gone));
    }

    /**
     * One state with its tone.
     *
     * @param  string  $label
     * @param  StateTone  $tone
     * @param  Option<string>  $since
     * @param  Option<string>  $from
     * @return MachineStatusData
     */
    private function statusOf(
        string $label,
        StateTone $tone,
        Option $since = new None(),
        Option $from = new None(),
    ): MachineStatusData {
        return MachineStatusData::from([
            'label' => $label,
            'tone' => $tone,
            'since' => $since,
            'from' => $from,
        ]);
    }

    /**
     * A stored time as a browser reads it.
     */
    private static function moment(string $stored): string
    {
        return Carbon::parse($stored)->toIso8601String();
    }
}
