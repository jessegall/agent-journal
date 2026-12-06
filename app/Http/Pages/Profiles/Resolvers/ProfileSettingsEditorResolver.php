<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Resolvers;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Profiles\ProfilesRequest;
use App\Profiles\Data\ProfileSettingsEditorData;
use App\Profiles\Models\Profile;
use App\Profiles\ProfileSettingsService;
use App\Resolvers\Profiles\ProfileResolver;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * @extends PageDataResolver<ProfileSettingsEditorData|Optional>
 */
#[Scoped]
final class ProfileSettingsEditorResolver extends PageDataResolver
{
    public function __construct(
        private readonly ProfilesRequest $request,
        private readonly CurrentAuthorizer $access,
        private readonly ProfileSettingsService $settings,
    ) {}

    protected function resolveValue(): ProfileSettingsEditorData|Optional
    {
        if (! $this->canEditProfiles()) {
            return Optional::create();
        }

        $profile = ProfileResolver::byKey($this->request->targetProfileKey())->one()->resolve();

        if ($profile->isRetired()) {
            return Optional::create();
        }

        return $this->settings->editorFor($profile);
    }

    private function canEditProfiles(): bool
    {
        return $this->access->isAuthorizedForModel(Profile::class, AccessType::AdministerProfiles);
    }
}
