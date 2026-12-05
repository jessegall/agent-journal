<?php

declare(strict_types=1);

namespace App\Http\Pages\Profiles\Resolvers;

use App\Access\Contracts\CurrentAuthorizer;
use App\Agents\Enums\AccessType;
use App\Http\Pages\Resolver;
use App\Http\Requests\Profiles\ProfilesRequest;
use App\Profiles\Data\ProfileSettingsEditorData;
use App\Profiles\Models\Profile;
use App\Profiles\Policies\ProfileAdministrationPolicy;
use App\Profiles\ProfileSettingsService;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<ProfileSettingsEditorData|Optional>
 */
final class ProfileSettingsEditorResolver extends Resolver
{
    public function __construct(
        private readonly ProfilesRequest $request,
        private readonly CurrentAuthorizer $access,
        private readonly ProfileSettingsService $settings,
    ) {}

    public function resolve(): ProfileSettingsEditorData|Optional
    {
        if (! $this->request->isShowingOne() || ! $this->canEditProfiles()) {
            return Optional::create();
        }

        $profile = Profile::findByKey($this->request->targetProfileKey());

        if ($profile->isRetired()) {
            return Optional::create();
        }

        return $this->settings->editorFor($profile);
    }

    private function canEditProfiles(): bool
    {
        $editing = [AccessType::Edit];
        $editable = $this->access->filterActions(ProfileAdministrationPolicy::class, Profile::class, $editing);

        return $editable !== [];
    }
}
