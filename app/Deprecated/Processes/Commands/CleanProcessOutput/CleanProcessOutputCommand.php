<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\CleanProcessOutput;

use App\Deprecated\Processes\Data\CleanPreview;
use App\Deprecated\Processes\ProcessCommand;

/**
 * A user removes the stored output of ended runs, after seeing a preview of what goes; their segments say the output
 * was removed and their receipts stay.
 *
 * @extends ProcessCommand<CleanPreview>
 *
 * @deprecated
 */
final readonly class CleanProcessOutputCommand extends ProcessCommand
{
    /**
     * @param  list<string>  $runIds
     */
    public function __construct(public array $runIds, public bool $isPreview) {}
}
