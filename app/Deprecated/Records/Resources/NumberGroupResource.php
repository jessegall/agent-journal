<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Resources;

use App\Deprecated\Sharing\Resources\ShareResource;
use App\Deprecated\Skills\Resources\SkillResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A number group as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class NumberGroupResource extends Resource
{
    /**
     * @param  Collection<int, ShareResource>  $shares
     * @param  Collection<int, SkillResource>  $skills
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $holderType,
        #[Ulid]
        public readonly string $holderId,
        public readonly string $recordType,
        public readonly int $lastNumber,
        public readonly CarbonImmutable|null $retiredAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[DataCollectionOf(ShareResource::class)]
        public readonly Collection $shares = new Collection(),
        #[DataCollectionOf(SkillResource::class)]
        public readonly Collection $skills = new Collection(),
    ) {}
}
