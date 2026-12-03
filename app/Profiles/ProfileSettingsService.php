<?php

declare(strict_types=1);

namespace App\Profiles;

use App\Access\Contracts\PolicyCatalogue;
use App\Drivers\DriverService;
use App\Http\Pages\ListPage\Data\FormData;
use App\Profiles\Data\PolicyGrant;
use App\Profiles\Data\ProfileDriverChoice;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Data\ProfileSettingsEditorData;
use App\Profiles\Data\ProfileSnapshot;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileRevision;
use App\Skills\Enums\SkillAccess;
use App\Skills\Models\ProfileSkill;
use Illuminate\Contracts\Routing\UrlGenerator;

final readonly class ProfileSettingsService
{
    public function __construct(
        private DriverService $drivers,
        private PolicyCatalogue $policies,
        private UrlGenerator $urls,
    ) {}

    public function editorFor(Profile $profile): ProfileSettingsEditorData
    {
        $key = ProfileKey::fromString($profile->key);
        $draft = ProfileDraft::createForProfile($key);
        $active = ProfileRevision::findCurrentOf($profile)->snapshot($key);
        $settings = $draft->settings_draft ?? new ProfileSettingsData(
            $profile->label, (string) $profile->description, $active->driverDefaults, $active->authorization->grants, [],
        );
        $parameters = ['profile' => $key->key];

        return new ProfileSettingsEditorData(
            $draft->settings_version,
            $active->revision,
            $draft->base_active_revision,
            $settings,
            array_map(ProfileDriverChoice::fromDriver(...), $this->drivers->containerDrivers()),
            $this->grantChoices($active),
            FormData::forAction('save', 'Save settings draft', $this->urls->route('accounts.profile-stage', $parameters, false)),
            FormData::forAction('apply', 'Apply settings', $this->urls->route('accounts.profile-apply', $parameters, false)),
            $this->urls->route('scripts.profile-script', $parameters, false),
        );
    }

    public function assertCanSave(Profile $profile, int $activeRevision, ProfileSettingsData $settings): void
    {
        $active = ProfileRevision::findCurrentOf($profile)->snapshot(ProfileKey::fromString($profile->key));
        if ($profile->isRetired() || $active->revision !== $activeRevision) {
            throw ProfileDraftRefused::settingsChanged();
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

        $accesses = ProfileSkill::resolveAccessesOf($profile->id);
        foreach ($settings->skills as $change) {
            if (($accesses[$change->skill] ?? SkillAccess::Access) !== $change->expected) {
                throw ProfileDraftRefused::settingsChanged();
            }
        }
    }

    /** @return list<PolicyGrant> */
    private function grantChoices(ProfileSnapshot $active): array
    {
        $choices = BuiltInAuthorizations::for($active->base, $this->policies->grantable())->grants;

        foreach ($active->authorization->grants as $grant) {
            if (! array_any($choices, fn (PolicyGrant $choice) => $choice->isFor($grant->policy, $grant->access))) {
                $choices[] = $grant;
            }
        }

        return $choices;
    }
}
