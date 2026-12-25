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
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * One saved version of a skill as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SkillRevisionResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $skillId
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $name
     * @param  string  $body
     * @param  string  $description
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<SkillResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $skillId,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $name,
        public readonly string $body,
        public readonly string $description,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Skill::class)]
        public readonly Option $root,
    ) {}
}
