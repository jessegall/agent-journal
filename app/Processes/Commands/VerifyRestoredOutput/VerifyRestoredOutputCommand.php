<?php

declare(strict_types=1);

namespace App\Processes\Commands\VerifyRestoredOutput;

use App\Processes\Data\RestoredCaptureState;
use App\Processes\ProcessCommand;

/**
 * After an operator restored files to the output disk, a user checks a run's segments against their original chunk
 * checksums; only segments whose every byte matches become complete again.
 *
 * @extends ProcessCommand<RestoredCaptureState>
 *
 * @deprecated
 */
final readonly class VerifyRestoredOutputCommand extends ProcessCommand
{
    public function __construct(public string $runId) {}
}
