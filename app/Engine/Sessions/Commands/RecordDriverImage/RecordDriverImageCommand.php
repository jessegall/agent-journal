<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\RecordDriverImage;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Command;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Resources\DriverImageResource;

/**
 * Records one change to the inventory of built images; only the journal's own image work sends it.
 *
 * @extends Command<DriverImageResource>
 */
#[InternalCommand]
final readonly class RecordDriverImageCommand extends Command
{
    public function __construct(public ImageChange $change) {}
}
