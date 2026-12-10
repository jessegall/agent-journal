<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * The actor whose share proposals a caller asks for.
 *
 * @deprecated
 */
final readonly class RequesterSelection
{
    public function __construct(public ActorReference $requester) {}
}
