<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Skills\Models\SkillRevision;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;

/**
 * The catalogue publication requested by one saved skill change.
 *
 * @deprecated
 */
final class SkillRefreshRequestResource extends Resource
{
    /**
     * @param  RelatedResource<SkillRevisionResource>  $skillRevision
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $skillRevisionId,
        public readonly bool $isRetirement,
        public readonly CarbonImmutable|null $publishedAt = null,
        #[RelatedResourceOf(SkillRevision::class)]
        public readonly RelatedResource $skillRevision = new RelatedResource(),
    ) {}
}
