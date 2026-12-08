<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Resolvers;

use App\Agents\Enums\AccessType;
use App\Http\Pages\PageDataResolver;
use Domain\Profiles\Data\ProfileSettingsEditorData;
use Domain\Profiles\Http\Requests\ProfilesRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Support\ProfileSettingsService;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Spatie\LaravelData\Optional;

/**
 * @extends PageDataResolver<ProfileSettingsEditorData|Optional>
 */
#[Scoped]
final class ProfileSettingsEditorDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProfilesRequest $request,
        private readonly Gate $gate,
        private readonly ProfileSettingsService $settings,
    ) {}

    protected function resolveValue(): ProfileSettingsEditorData|Optional
    {
        if (! $this->canEditProfiles()) {
            return Optional::create();
        }

        $key = $this->request->targetProfileKey()->start;
        $profile = KeyedProfileResolver::withKey($key)->resolve();

        if ($profile->isRetired()) {
            return Optional::create();
        }

        return $this->settings->editorFor($profile);
    }

    private function canEditProfiles(): bool
    {
        return $this->gate->allows(AccessType::AdministerProfiles->ability(), Profile::class);
    }
}
