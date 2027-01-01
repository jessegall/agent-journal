<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use Domain\Core\Agents;
use Domain\Core\Agents\Dto\WorkProgress;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Gives how far each of the agents is with the work it was given as a child agent, by its id; one that is no child
 * agent is left out.
 *
 * @extends ResultFormat<Collection<string, WorkProgress>>
 */
#[Scoped]
#[Bind(Agents\WorkProgresses::class)]
interface WorkProgresses extends ResultFormat {}
