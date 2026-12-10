<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\Dtos\WorkReference;
use Spatie\LaravelData\Dto;

/**
 * One stop to prepare: who stops, on what work, under which profile revision and access, and the stop's own
 * reference, which a replay of the same stop repeats.
 *
 * @deprecated
 */
final class StopPreparationRequest extends Dto
{
    public function __construct(
        public readonly ActorReference $actor,
        public readonly WorkReference $work,
        public readonly StartProfileKey $profileKey,
        public readonly int $startRevision,
        public readonly AccessPolicy $access,
        public readonly string $trigger,
    ) {}
}
