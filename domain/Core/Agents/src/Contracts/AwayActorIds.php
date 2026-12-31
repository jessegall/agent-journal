<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use Domain\Core\Agents;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives the actors of the agents that run in a place of their own, such as a terminal, and are offline.
 *
 * @extends ResultFormat<list<string>>
 */
#[Scoped]
#[Bind(Agents\AwayActorIds::class)]
interface AwayActorIds extends ResultFormat
{}
