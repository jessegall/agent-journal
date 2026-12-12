<?php

declare(strict_types=1);

namespace Domain\Skills\Resources;

use App\Engine\Data\JournalResource;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A reader of a skill as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class SkillReaderResource extends JournalResource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $skillId,
        #[Ulid]
        public readonly string $actorId,
    ) {}
}
