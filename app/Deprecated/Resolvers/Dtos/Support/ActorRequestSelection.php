<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * What an actor sent under one request id, as a caller asks for it.
 *
 * @deprecated
 */
final readonly class ActorRequestSelection
{
    public function __construct(public ActorReference $actor, public string $requestId) {}
}
