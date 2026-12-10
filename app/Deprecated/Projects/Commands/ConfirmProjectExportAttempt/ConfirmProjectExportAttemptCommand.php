<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt;

use App\Deprecated\Projects\Data\ConfirmedProjectExport;
use App\Deprecated\Projects\ProjectCommand;

/**
 * The owner confirms the folder the script reported: it is asked for under an id its name gives, for the updater to
 * check and bind, and the request ends confirmed.
 *
 * @extends ProjectCommand<ConfirmedProjectExport>
 *
 * @deprecated
 */
final readonly class ConfirmProjectExportAttemptCommand extends ProjectCommand
{
    public function __construct(public string $attemptId) {}
}
