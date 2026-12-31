<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use Domain\Projects\Contracts\FolderServiceNews;
use Domain\Terminals\Enums\WaiterHeader;
use Domain\Terminals\Support\FolderClientVersion;
use Domain\Terminals\Support\MachineMark;
use Domain\Terminals\Support\MachinePresence;
use Domain\Terminals\Support\OldFolderServices;
use Domain\Terminals\Support\WantedStarts;
use Illuminate\Http\Request;
use Override;

/**
 * Notifies the service of a linked folder that an agent of a closed terminal waits for its machine.
 */
final readonly class TerminalWaitingStartsNews implements FolderServiceNews
{
    public function __construct(
        private WantedStarts $wanted,
        private OldFolderServices $oldServices,
        private FolderClientVersion $version,
        private MachinePresence $machines,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function headersFor(Request $request, string $projectId): array
    {
        $mark = MachineMark::in($request);

        // A service that names no machine runs from a copy that cannot start such an agent.
        if ($mark->isEmpty()) {
            $this->oldServices->note($projectId);

            return [];
        }

        $this->noteCopy($request, $projectId);

        foreach ($mark as $machine) {
            $this->machines->note($machine);

            if ($this->wanted->waitOn($machine)) {
                return [WaiterHeader::WaitingStarts->value => 'yes'];
            }
        }

        return [];
    }

    /**
     * Keeps whether the service's copy of the scripts is the current one.
     */
    private function noteCopy(Request $request, string $projectId): void
    {
        if ($request->header(WaiterHeader::FolderClient->value) === $this->version->current()) {
            $this->oldServices->forget($projectId);

            return;
        }

        $this->oldServices->note($projectId);
    }
}
