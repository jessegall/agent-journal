<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Domains\Contracts\ResultFormat;
use Domain\Core\Agents;
use Domain\Core\Agents\Dto\WorkMessageContent;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Gives what agents and their child agents wrote each other with its text as it is now, by its id; one whose message
 * was deleted is left out.
 *
 * @extends ResultFormat<Collection<string, WorkMessageContent>>
 */
#[Scoped]
#[Bind(Agents\WorkMessageContents::class)]
interface WorkMessageContents extends ResultFormat
{}
