<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Sessions\Resources\DriverRunFileChangeResource;
use Domain\Core\Agents;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Support\Collection;

/**
 * Gives the files each of the agents changed for its work as a child agent, by its id, the newest first.
 *
 * @extends ResultFormat<Collection<string, list<DriverRunFileChangeResource>>>
 */
#[Bind(Agents\WorkFileChanges::class)]
interface WorkFileChanges extends ResultFormat
{}
