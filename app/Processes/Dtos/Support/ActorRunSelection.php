<?php

declare(strict_types=1);

namespace App\Processes\Dtos\Support;

use App\Actors\ActorReference;

/**
 * The runs of an actor a caller asks for, by their ids.
 */
final readonly class ActorRunSelection
{
    /**
     * @param  list<string>  $ids
     */
    public function __construct(
        public ActorReference $actor,
        public array $ids,
    ) {}
}
