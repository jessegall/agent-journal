<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordShippedSample;

use App\Bus\Attributes\HandledBy;
use App\Shell\Dtos\ProofSample;
use App\Shell\Dtos\ShippedReader;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * One stored sample of a shipped reader recorded as an approved sample run of its request, read in full and settled;
 * only the install of that reader runs it.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(RecordShippedSampleHandler::class)]
final readonly class RecordShippedSampleCommand extends ShellCommand
{
    public function __construct(public string $requestId, public ShippedReader $reader, public ProofSample $sample) {}
}
