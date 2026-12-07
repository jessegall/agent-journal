<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Http\Pages\ListPage\Data\FormData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Access\Data\PolicyGrant;
use App\Sessions\Data\ProfileDriverChoice;

#[TypeScript]
final class ProfileSettingsEditorData extends Data
{
    /** @param list<ProfileDriverChoice> $drivers
     * @param  list<PolicyGrant>  $grantChoices
     * @param  array<int, string>  $tiers
     */
    public function __construct(
        public readonly int $settingsVersion,
        public readonly int $activeRevision,
        public readonly int|null $baseActiveRevision,
        public readonly ProfileSettingsData $settings,
        #[DataCollectionOf(ProfileDriverChoice::class)]
        public readonly array $drivers,
        #[DataCollectionOf(PolicyGrant::class)]
        public readonly array $grantChoices,
        public readonly FormData $save,
        public readonly FormData $apply,
        public readonly string $scriptAddress,
        public readonly ProfileSettingsData $activeSettings,
        public readonly bool $isBuiltIn,
        #[LiteralTypeScriptType('Record<string, string>')]
        public readonly array $tiers,
    ) {}
}
