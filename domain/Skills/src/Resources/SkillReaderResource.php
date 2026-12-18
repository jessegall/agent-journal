<?php

declare(strict_types=1);

namespace Domain\Skills\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Skills\Models\Skill;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A reader of a skill as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SkillReaderResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $skillId
     * @param  string  $actorId
     * @param  Carbon  $readAt
     * @param  Option<SkillResource>  $root
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $skillId,
        #[Ulid]
        public readonly string $actorId,
        public readonly Carbon $readAt,
        #[RelatedResourceOf(Skill::class)]
        public readonly Option $root,
    ) {}
}
