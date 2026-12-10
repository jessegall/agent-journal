<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Resources;

use App\Deprecated\Skills\Data\GeneratedSkillData;
use App\Deprecated\Skills\Enums\GenerationStatus;
use Carbon\CarbonImmutable;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill generation as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class SkillGenerationResource extends Resource
{
    /**
     * @param  list<GeneratedSkillData>  $entries
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly GenerationStatus $status,
        #[DataCollectionOf(GeneratedSkillData::class)]
        public readonly array $entries,
        public readonly string|null $errorReason = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}

    /**
     * The generated skill of the key; none when the generation holds no such skill.
     *
     * @return Option<GeneratedSkillData>
     */
    public function entry(string $key): Option
    {
        $found = array_find($this->entries, static fn (GeneratedSkillData $entry) => $entry->key === $key);

        return Option::fromValue($found);
    }
}
