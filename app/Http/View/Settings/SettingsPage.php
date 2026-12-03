<?php

declare(strict_types=1);

namespace App\Http\View\Settings;

use App\Records\Models\SettingsRecord;
use App\Settings\Contracts\SettingsCatalogue;
use App\Settings\CoreSettings;
use App\Settings\Data\SettingGroupData;
use App\Settings\Data\SettingsCatalogueData;
use App\Settings\Data\ToggleGroupAvailabilityData;
use App\Settings\Enums\GroupAvailability;
use App\Settings\Setting\SettingRegistry;
use Illuminate\Http\Request;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Settings page: every owner's settings as groups in the order the page lists them, and the group asked for.
 */
#[TypeScript]
final class SettingsPage extends Data
{
    private const array ORDER = [
        'general',
        'tasks',
        'plans',
        'documents',
        'sequences',
        'memory',
        'reminders',
        'helpers',
    ];

    private const string DOMAIN_SWITCH = 'domain_';

    /**
     * The key of the group asked for, or '' for the first.
     */
    public readonly string $section;

    public readonly bool $isSetupRequired;

    /**
     * @var list<SettingsGroupView>
     */
    #[DataCollectionOf(SettingsGroupView::class)]
    public readonly Lazy|array $groups;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(SettingsCatalogue::class)]
        public readonly SettingsCatalogue $catalogue,
        #[Hidden, FromContainer(CoreSettings::class)]
        public readonly CoreSettings $core,
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $request,
    ) {
        $this->section = $this->request->string('section')->toString();

        $this->isSetupRequired = ! SettingsRecord::isStorageReady();
        $this->groups = Lazy::closure(fn () => $this->resolveGroups());
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<SettingsGroupView>
     */
    private function resolveGroups(): array
    {
        if ($this->isSetupRequired) {
            return [];
        }

        $ranked = [];

        foreach ($this->catalogue->everyOwner() as $owner) {
            foreach ($owner->groups as $group) {
                $ranked[] = [
                    $this->rank($owner, $group),
                    $this->viewOf($owner, $group),
                ];
            }
        }

        usort($ranked, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return array_column($ranked, 1);
    }

    // ----------[ Internals ]----------

    private function viewOf(SettingsCatalogueData $owner, SettingGroupData $group): SettingsGroupView
    {
        $key = $group->identity->key;

        $availability = $group->availability;

        $isSwitched = $availability instanceof ToggleGroupAvailabilityData;

        $isOn = $availability instanceof ToggleGroupAvailabilityData
            && $availability->state === GroupAvailability::Enabled;

        $rows = array_map(SettingRowView::fromSetting(...), $group->settings);

        return new SettingsGroupView(
            owner: $owner->owner,
            revision: $owner->revision,
            key: $key,
            label: $group->label,
            description: $group->description,
            isSwitched: $isSwitched,
            isOn: $isOn,
            rows: $rows,
        );
    }

    /**
     * Where a group reads in the order: a Core group by its own key, a domain's switch by its domain's name and any
     * other group by its owner, so a domain's own settings follow its switch.
     */
    private function rank(SettingsCatalogueData $owner, SettingGroupData $group): int
    {
        $key = $group->identity->key;

        $subject = match (true) {
            $owner->owner !== SettingRegistry::CORE => strtolower($owner->owner),
            str_starts_with($key, self::DOMAIN_SWITCH) => substr($key, strlen(self::DOMAIN_SWITCH)),
            default => $key,
        };

        $position = array_search($subject, self::ORDER, true);
        $isSwitched = $group->availability instanceof ToggleGroupAvailabilityData;

        return 2 * $this->orderPosition($position) + ($isSwitched ? 0 : 1);
    }

    private function orderPosition(int|false $position): int
    {
        if ($position !== false) {
            return $position;
        }

        return count(self::ORDER);
    }
}
