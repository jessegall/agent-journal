<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sessions;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the run an actor has open, once for all states of one walk.
 */
#[Scoped]
#[Bind(Sessions\OpenRunReader::class)]
interface OpenRunReader
{
    /**
     * The open run of the actor, with the run whose container or terminal runs its programs; none while it has none.
     *
     * @param  string  $actorId
     * @return Option<DriverRunContract>
     */
    public function openRunOf(string $actorId): Option;
}
