<?php

declare(strict_types=1);

namespace App\Shell\Commands\RecordShippedSample;

use App\Bus\Command;
use App\Shell\Dtos\ProofSample;
use App\Shell\Dtos\ShippedReader;

/**
 * One stored sample of a shipped reader recorded as an approved sample run of its request, read in full and settled;
 * only the install of that reader runs it.
 *
 * @extends Command<string>
 */
final readonly class RecordShippedSampleCommand extends Command
{
    public function __construct(public string $requestId, public ShippedReader $reader, public ProofSample $sample) {}
}
