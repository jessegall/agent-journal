<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Jobs\PackProjectTransfer;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;

/**
 * Which way a transfer moves files: from the linked machine to the journal, or from the journal to the machine.
 */
enum TransferDirection: string
{
    use ComparesSelf;

    case Get = 'get';
    case Send = 'send';

    /**
     * The job that moves the chosen files of the transfer: sending writes them into a copy of the project's files,
     * getting packs them for the machine to download.
     *
     * @param  Project  $project
     * @param  ProjectTransfer  $transfer
     * @return Option<BusMessage>
     */
    public function jobFor(Project $project, ProjectTransfer $transfer): Option
    {
        return match ($this) {
            self::Send => $transfer->operation_id->flatMap(
                static fn (string $operationId): Option => $project->getOperation($operationId)->jobOf($project),
            ),
            self::Get => new Some(new PackProjectTransfer($project->id, $transfer->id)),
        };
    }

    /**
     * What the action that opens the dialog of this direction is called.
     */
    public function dialogLabel(): string
    {
        return match ($this) {
            self::Send => __('projects.send_files_dialog.open'),
            self::Get => __('projects.get_files_dialog.open'),
        };
    }
}
