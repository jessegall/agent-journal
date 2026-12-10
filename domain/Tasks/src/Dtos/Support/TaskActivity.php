<?php

declare(strict_types=1);

namespace Domain\Tasks\Dtos\Support;

use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * @deprecated
 */
final readonly class TaskActivity
{
    public function __construct(
        public string $id,
        public ActorReference $actor,
        public int $sequence,
        public CarbonImmutable $at,
    ) {}
}
