<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use Domain\Core\Agents;
use Domain\Core\Agents\Dto\WorkProgress;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Gives how far each of the agents is that starts, works or waits as a child agent, by its id. Those whose work is over
 * for sure are left out first, as reading how far one is takes a few queries.
 *
 * @extends ResultFormat<Collection<string, WorkProgress>>
 */
#[Bind(Agents\AgentsAtWork::class)]
interface AgentsAtWork extends ResultFormat
{}
