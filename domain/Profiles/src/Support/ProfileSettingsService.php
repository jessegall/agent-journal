<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Access\BuiltInAuthorizationCatalogue;
use App\Access\Contracts\PolicyCatalogue;
use App\Access\Data\PolicyGrant;
use App\Agents\Enums\ModelTier;
use App\Agents\Resources\ProfileResource;
use App\Drivers\Contracts\ContainerDriver;
use App\Drivers\DriverService;
use App\Http\Pages\ListPage\Data\FormData;
use App\Sessions\Data\ProfileDriverDefault;
use App\Sessions\Data\ProfileSnapshot;
use App\Sessions\Support\StartProfileKey;
use App\Skills\Enums\SkillAccess;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Data\ProfileSettingsEditorData;
use Domain\Profiles\Data\ProfileSkillChange;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resources\ProfileDraftResource;
use Illuminate\Contracts\Routing\UrlGenerator;

final readonly class ProfileSettingsService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileDraftResolver $draft,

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

        if ($this->hasStaleRevision($profile, $active, $activeRevision)) {
            throw ProfileDraftRefused::settingsChanged();
        }

        $this->assertDriverAndGrantsOffered($settings, $active);

        $accesses = $profile->skillAccessByKey();

        foreach ($settings->skills as $change) {
            if ($this->hasChangedSkillAccess($accesses, $change)) {
                throw ProfileDraftRefused::settingsChanged();
            }
        }
    }

    private function activeSnapshot(Profile $profile): ProfileSnapshot
    {
        $key = $profile->key;
        $profile->assertHasRevision();
        $revision = $profile->currentRevision;

        return $revision->snapshot($key);
    }

    /**
     * @return list<PolicyGrant>
     */
    private function grantChoices(ProfileSnapshot $active): array
    {
        $choices = BuiltInAuthorizationCatalogue::for($active->base, $this->policies->grantable())->grants;

        foreach ($active->authorization->grants as $grant) {
            if (! $this->hasGrant($choices, $grant)) {
                $choices[] = $grant;
            }
        }

        return $choices;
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
            if (! $this->hasGrant($offered, $grant)) {
                throw ProfileDraftRefused::settingsChanged();
            }
        }

        foreach ($settings->defaults->drivers as $defaults) {
            $driver = $this->drivers->containerDriver($defaults->driver);

            if ($this->hasUnsupportedDriverDefaults($defaults, $driver)) {
                throw ProfileDraftRefused::invalidDriverDefaults($driver->label());
            }
        }
    }

    /** @param list<PolicyGrant> $offered */
    private function hasGrant(array $offered, PolicyGrant $grant): bool
    {
        return array_any($offered, fn (PolicyGrant $choice) => $choice->isFor($grant->policy, $grant->access));
    }

    private function hasStaleRevision(
        Profile $profile,
        ProfileSnapshot $active,
        int $activeRevision,
    ): bool {
        return $profile->isRetired() || $active->revision !== $activeRevision;
    }

    /** @param  array<array-key, mixed>  $accesses */
    private function hasChangedSkillAccess(array $accesses, ProfileSkillChange $change): bool
    {
        return ($accesses[$change->skill] ?? SkillAccess::Access) !== $change->expected;
    }

    private function hasUnsupportedDriverDefaults(
        ProfileDriverDefault $defaults,
        ContainerDriver $driver,
    ): bool {
        return ($defaults->model !== null && ! in_array($defaults->model, $driver->models(), true))
            || ($defaults->effort !== null && ! in_array($defaults->effort, $driver->efforts(), true));
    }
}
