<?php

declare(strict_types=1);

namespace App\Sharing\Dtos\Support;

use App\Actors\ActorReference;

/**
 * The actor whose share proposals a caller asks for.
 *
 * @deprecated
 */
final readonly class RequesterSelection
{
    public function __construct(public ActorReference $requester) {}
}
