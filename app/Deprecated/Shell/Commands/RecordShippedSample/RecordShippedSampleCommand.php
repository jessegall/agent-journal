<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RecordShippedSample;

use App\Deprecated\Shell\Dtos\ProofSample;
use App\Deprecated\Shell\Dtos\ShippedReader;
use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * One stored sample of a shipped reader recorded as an approved sample run of its request, read in full and settled;
 * only the install of that reader runs it.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class RecordShippedSampleCommand extends ShellCommand
{
    public function __construct(public string $requestId, public ShippedReader $reader, public ProofSample $sample) {}
}
