<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Which way a transfer moves files: from the linked machine to the journal, or from the journal to the machine.
 */
enum TransferDirection: string
{
    use ComparesSelf;

    case Get = 'get';
    case Send = 'send';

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
