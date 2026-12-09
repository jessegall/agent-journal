<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages\Profiles\Resolvers;

use App\Agents\Enums\AccessType;
use App\Agents\Enums\ModelTier;
use App\Agents\Resources\ProfileResource;
use App\Drivers\DriverService;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\PageDataResolver;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Data\ProfileSettingsEditorData;
use Domain\Profiles\Http\Requests\ProfilesRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Resolvers\WorkingDraftResolver;
use Domain\Profiles\Resources\ProfileDraftResource;
use Domain\Profiles\Support\ProfileSettingsService;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Routing\UrlGenerator;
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
        private readonly DriverService $drivers,
        private readonly UrlGenerator $urls,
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

        return $this->editorFor($profile);
    }

    private function canEditProfiles(): bool
    {
        return $this->gate->allows(AccessType::AdministerProfiles->ability(), Profile::class);
    }

    private function editorFor(Profile $profile): ProfileSettingsEditorData
    {
        $resource = $profile->asResource();
        $key = $resource->key;
        $draft = WorkingDraftResolver::of($key)->resolve();
        $draftResource = $draft->asResource();
        $active = $profile->activeSnapshot();

        return $this->editor($resource, $key, $draftResource, $active);
    }

    private function editor(
        ProfileResource $resource,
        StartProfileKey $key,
        ProfileDraftResource $draftResource,
        ProfileSnapshot $active,
    ): ProfileSettingsEditorData {
        $activeSettings = ProfileSettingsData::from([
            'label' => $resource->label,
            'description' => $resource->description,
            'defaults' => $active->driverDefaults,
            'grants' => $active->authorization->grants,
            'skills' => [],
            'preferredTier' => $active->preferredTier,
            'preferredDriver' => ['driver' => $active->start->preferredDriver],
        ]);

        $settings = $draftResource->settingsDraft ?? $activeSettings;
        $tiers = [];

        foreach (ModelTier::cases() as $tier) {
            $tiers[$tier->value] = $tier->label();
        }

        $parameters = ['profile' => $key->key];
        $availableDrivers = $this->drivers->containerDrivers();
        $grants = $this->settings->grantChoices($active);
        $saveUrl = $this->urls->route('accounts.profile-stage', $parameters, false);
        $applyUrl = $this->urls->route('accounts.profile-apply', $parameters, false);
        $scriptUrl = $this->urls->route('scripts.profile-script', $parameters, false);
        $save = FormData::forAction('save', 'Save settings draft', $saveUrl);
        $apply = FormData::forAction('apply', 'Apply settings', $applyUrl);

        return ProfileSettingsEditorData::from([
            'settingsVersion' => $draftResource->settingsVersion,
            'activeRevision' => $active->revision,
            'baseActiveRevision' => $draftResource->baseActiveRevision,
            'settings' => $settings,
            'drivers' => $availableDrivers,
            'grantChoices' => $grants,
            'save' => $save,
            'apply' => $apply,
            'scriptAddress' => $scriptUrl,
            'activeSettings' => $activeSettings,
            'isBuiltIn' => $active->base->isScriptEditor(),
            'tiers' => $tiers,
        ]);
    }
}
