<?php

declare(strict_types=1);

namespace App\Profiles\Resources;

use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\ProfileKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A profile draft as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProfileDraftResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly ProfileKey $profileKey,
        public readonly int $revision,
        public readonly int $workingVersion,
        #[Ulid]
        public readonly string|null $currentRevisionId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
        public readonly int $settingsVersion = 0,
        public readonly int|null $baseActiveRevision = null,
        public readonly ProfileSettingsData|null $settingsDraft = null,
    ) {}
}
