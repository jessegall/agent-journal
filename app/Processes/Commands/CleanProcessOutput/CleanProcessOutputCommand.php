<?php

declare(strict_types=1);

namespace App\Processes\Commands\CleanProcessOutput;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Data\CleanPreview;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * A user removes the stored output of ended runs, after seeing a preview of what goes; their segments say the output
 * was removed and their receipts stay.
 *
 * @extends ProcessCommand<CleanPreview>
 */
#[HandledBy(CleanProcessOutputHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class CleanProcessOutputCommand extends ProcessCommand
{
    /**
     * @param  list<string>  $runIds
     */
    public function __construct(public array $runIds, public bool $isPreview) {}
}
