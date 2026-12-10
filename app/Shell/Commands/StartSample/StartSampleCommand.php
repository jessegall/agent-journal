<?php

declare(strict_types=1);

namespace App\Shell\Commands\StartSample;

use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * The permitted actor starts the approved sample of a request once; the same request key returns the same run.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class StartSampleCommand extends ShellCommand
{
    public function __construct(public string $shellRequestId, public string $permitId, public string $requestKey) {}
}
