<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordProgramImage;

use App\Engine\Bus\Command;
use App\Engine\Bus\Contracts\InternalCommand;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Resources\ProgramImageResource;

/**
 * Records one change to the inventory of built images; only the journal's own image work sends it.
 *
 * @extends Command<ProgramImageResource>
 */
final readonly class RecordProgramImageCommand extends Command implements InternalCommand
{
    public function __construct(public ImageChange $change) {}
}
