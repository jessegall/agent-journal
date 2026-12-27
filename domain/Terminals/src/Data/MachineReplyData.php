<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Enums\MachineStatus;
use SensitiveParameter;

/**
 * The journal's answer to an authenticated worker that reported its status.
 */
final class MachineReplyData extends JournalData
{
    /**
     * @param  MachineStatus  $status
     * @param  string  $label
     * @param  string  $name
     * @param  Option<TerminalAgentStartData>  $start
     * @param  Option<string>  $clientDigest
     * @param  Option<MachineProjectData>  $project
     * @param  list<MachineAgentRowData>  $agents
     * @param  list<string>  $stops
     * @param  list<string>  $stopped
     * @param  MachineRoomData  $room
     * @param  list<string>  $prepared
     * @param  Option<MachineWorkerUpdateData>  $workerUpdate
     * @param  list<string>  $snapshotRuns
     * @param  Option<string>  $settings  where the machine opens the settings of the journal in a browser
     */
    public function __construct(
        public readonly MachineStatus $status,
        public readonly string $label,
        public readonly string $name,
        #[SensitiveParameter]
        public readonly Option $start,
        public readonly Option $clientDigest,
        public readonly Option $project,
        public readonly array $agents,
        public readonly array $stops,
        public readonly array $stopped,
        public readonly MachineRoomData $room,
        public readonly array $prepared,
        public readonly Option $workerUpdate,
        public readonly array $snapshotRuns = [],
        public readonly Option $settings = new None(),
    ) {}

    /**
     * Whether a connected worker can wait for work.
     */
    public function isIdle(): bool
    {
        return $this->status->is(MachineStatus::Online) && $this->room->agents === 0 && $this->stops === [];
    }
}
