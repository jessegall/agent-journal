<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Access\Data\AccessPolicy;
use App\States\Data\WorkReference;
use App\Support\ActorReference;
use Spatie\LaravelData\Dto;

/**
 * One stop to prepare: who stops, on what work, under which profile revision and access, and the stop's own
 * reference, which a replay of the same stop repeats.
 */
final class StopPreparationRequest extends Dto
{
    public function __construct(
        public readonly ActorReference $actor,
        public readonly WorkReference $work,
        public readonly string $profileKey,
        public readonly int $profileRevision,
        public readonly AccessPolicy $access,
        public readonly string $trigger,
    ) {}
}
