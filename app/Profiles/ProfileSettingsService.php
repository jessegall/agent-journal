<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Access\Contracts\PolicyCatalogue;
use App\Drivers\DriverService;
use App\Http\Pages\ListPage\Data\FormData;
use App\Profiles\Data\PolicyGrant;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Data\ProfileSettingsEditorData;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Enums\ModelTier;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\Profile;
use App\Profiles\Resources\ProfileDraftResource;
use App\Profiles\Resources\ProfileResource;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Resolvers\Profiles\Scopes\CurrentProfileRevisionScope;
use App\Resolvers\Skills\ProfileSkillResolver;
use App\Skills\Enums\SkillAccess;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Routing\UrlGenerator;

final readonly class ProfileSettingsService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileDraftResolver $draft,

        #[Resolver]
        private ProfileSkillResolver $skill,

        #[Resolver]
        private ProfileRevisionResolver $revision,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,
        private PolicyCatalogue $policies,
        private UrlGenerator $urls,

    ) {}

    public function editorFor(Profile $profile): ProfileSettingsEditorData
    {
        $resource = $profile->asResource();
        $key = $resource->key;
        $draft = $this->draft->forProfileOrNew($key)->resolve();
        $draftResource = $draft->asResource();
        $active = $this->activeSnapshot($profile);

        return $this->editor($resource, $key, $draftResource, $active);
    }

    public function assertCanSave(Profile $profile, int $activeRevision, ProfileSettingsData $settings): void
    {
        $active = $this->activeSnapshot($profile);

        if ($profile->isRetired() || $active->revision !== $activeRevision) {
            throw ProfileDraftRefused::settingsChanged();
        }

        $this->assertDriverAndGrantsOffered($settings, $active);

        $accesses = $this->skill->accessesFor($profile->id)->resolve();

        foreach ($settings->skills as $change) {
            if (($accesses[$change->skill] ?? SkillAccess::Access) !== $change->expected) {
                throw ProfileDraftRefused::settingsChanged();
            }
        }
    }

    private function activeSnapshot(Profile $profile): ProfileSnapshot
    {
        $key = $profile->key;
        $revision = $this->revision->withScope(new CurrentProfileRevisionScope($profile))->one()->resolve();

        return $revision->snapshot($key);
    }

    /**
     * @return list<PolicyGrant>
     */
    private function grantChoices(ProfileSnapshot $active): array
    {
        $choices = BuiltInAuthorizationCatalogue::for($active->base, $this->policies->grantable())->grants;

        foreach ($active->authorization->grants as $grant) {
            if (! array_any($choices, fn (PolicyGrant $choice) => $choice->isFor($grant->policy, $grant->access))) {
                $choices[] = $grant;
            }
        }

        return $choices;
    }

    private function editor(
        ProfileResource $resource,
        ProfileKey $key,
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
        $grants = $this->grantChoices($active);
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

    private function assertDriverAndGrantsOffered(ProfileSettingsData $settings, ProfileSnapshot $active): void
    {
        $preferredDriver = $settings->preferredDriver?->driver;

        if ($preferredDriver !== null) {
            $this->drivers->containerDriver($preferredDriver);
        }

        $offered = $this->grantChoices($active);

        foreach ($settings->grants as $grant) {
            if (! array_any($offered, fn (PolicyGrant $option) => $option->isFor($grant->policy, $grant->access))) {
                throw ProfileDraftRefused::settingsChanged();
            }
        }

        foreach ($settings->defaults->drivers as $defaults) {
            $driver = $this->drivers->containerDriver($defaults->driver);

            if (($defaults->model !== null && ! in_array($defaults->model, $driver->models(), true))
                || ($defaults->effort !== null && ! in_array($defaults->effort, $driver->efforts(), true))) {
                throw ProfileDraftRefused::invalidDriverDefaults($driver->label());
            }
        }
    }
}
