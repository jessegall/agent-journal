<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Skills\Models\SkillRevision;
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
