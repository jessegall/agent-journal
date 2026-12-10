<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\CancelProjectExportAttempt;

use App\Deprecated\Projects\ProjectCommand;

/**
 * The owner gives up a request to add a folder by its script: its code and any reported path are forgotten; a request
 * already confirmed stays confirmed.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class CancelProjectExportAttemptCommand extends ProjectCommand
{
    public function __construct(public string $attemptId) {}
}
