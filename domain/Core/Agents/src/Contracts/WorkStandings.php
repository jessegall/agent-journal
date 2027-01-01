<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use Domain\Core\Agents;
use Domain\Core\Agents\Dto\WorkStanding;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Gives how each of the agents stands as a child agent, by its id, read in the same few queries however many there are.
 * How far one is, is read only when its work may go on; one that was given no work is left out.
 *
 * @extends ResultFormat<Collection<string, WorkStanding>>
 */
#[Bind(Agents\WorkStandings::class)]
interface WorkStandings extends ResultFormat {}
