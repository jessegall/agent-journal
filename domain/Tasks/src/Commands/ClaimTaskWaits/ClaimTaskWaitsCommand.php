<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ClaimTaskWaits;

use App\Engine\Bus\Attributes\InternalCommand;
use Carbon\CarbonImmutable;
use Domain\Tasks\Commands\TaskCommand;

/**
 * Takes the waits a round read for that round alone, and gives back the ids of those no other round took first.
 *
 * @extends TaskCommand<list<string>>
 */
#[InternalCommand]
final readonly class ClaimTaskWaitsCommand extends TaskCommand
{
    /**
     * @param  array<string, CarbonImmutable>  $seenAt  by the id of each wait, its time as the round read it
     */
    public function __construct(public array $seenAt) {}
}
