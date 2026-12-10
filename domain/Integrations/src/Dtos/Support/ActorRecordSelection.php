<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos\Support;

use App\Deprecated\Actors\ActorReference;

/**
 * The records of an actor a caller asks for, by their ids.
 *
 * @deprecated
 */
final readonly class ActorRecordSelection
{
    /**
     * @param  list<string>  $ids
     */
    public function __construct(
        public ActorReference $actor,
        public array $ids,
    ) {}
}
