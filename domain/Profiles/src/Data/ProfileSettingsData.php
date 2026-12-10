<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Agents\Enums\ModelTier;
use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Sessions\Data\ProfileDriverDefaultSet;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * @deprecated
 */
#[TypeScript]
#[ValidationOnRead]
final class ProfileSettingsData extends Data
{
    /**
     * @param  list<ProfileSkillChange>  $skills
     */
    public function __construct(
        #[Min(1), Max(160)]
        public readonly string $label,
        #[Max(8000)]
        public readonly string $description,
        public readonly ProfileDriverDefaultSet $defaults,
        #[DataCollectionOf(ProfileSkillChange::class), Max(100)]
        public readonly array $skills,
        public readonly ModelTier|null $preferredTier = null,
        public readonly ProfileDriverPreference|null $preferredDriver = null,
    ) {}
}
