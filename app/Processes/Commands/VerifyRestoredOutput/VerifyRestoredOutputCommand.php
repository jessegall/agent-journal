<?php

declare(strict_types=1);

namespace App\Processes\Commands\VerifyRestoredOutput;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Processes\Data\RestoredCaptures;
use App\Shell\Policies\ProcessAdministrationPolicy;

/**
 * After an operator restored files to the output disk, a user checks a run's segments against their original chunk
 * checksums; only segments whose every byte matches become complete again.
 *
 * @extends Command<RestoredCaptures>
 */
#[Authorize(ProcessAdministrationPolicy::class, AccessType::Test)]
final readonly class VerifyRestoredOutputCommand extends Command
{
    public function __construct(public string $runId) {}
}
