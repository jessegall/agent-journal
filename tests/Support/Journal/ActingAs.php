<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Actors\Contracts\Actor;

/**
 * A step that somebody else takes, such as a user or an agent an earlier step made.
 */
final readonly class ActingAs implements Happening
{
    public function __construct(public Actor|string $actor, public mixed $happening) {}
}
