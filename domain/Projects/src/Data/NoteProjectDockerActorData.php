<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * The actor whose agent uses a project folder's own Docker, who else can reach it, and whether it holds data already.
 */
final class NoteProjectDockerActorData extends CommandData
{
    public function __construct(
        #[Filled]
        public readonly string $actorId,
        public readonly bool $isReachedByOthers,
        public readonly bool $hasEarlierData,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $actorId, bool $isReachedByOthers, bool $hasEarlierData): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
