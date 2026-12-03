<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadPartLive;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Processes\Policies\ProcessPolicy;
use App\Support\Command;

/**
 * Reads a part's newly committed output with its approved reader from the reader's last position; the result is
 * provisional and never a final assessment.
 *
 * @extends Command<string>
 */
#[Authorize(ProcessPolicy::class, AccessType::Read)]
final readonly class ReadPartLiveCommand extends Command
{
    public function __construct(public string $partRunId) {}
}
