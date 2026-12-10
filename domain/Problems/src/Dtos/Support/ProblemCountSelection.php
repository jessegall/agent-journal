<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos\Support;

use App\Actors\ActorReference;
use App\Support\Resolver\RecordPage;

/**
 * The problem counts an owner's console shows, each read as the total of a one-problem page.
 *
 * @deprecated
 */
final readonly class ProblemCountSelection
{
    public function __construct(
        public ActorReference $owner,
        public RecordPage $page,
    ) {}
}
