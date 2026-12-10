<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Settings\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\View\Settings\SettingsGroupView;
use App\Deprecated\Settings\Contracts\SettingsCatalogue;
use App\Deprecated\Settings\Data\SettingGroupData;
use App\Deprecated\Settings\Data\SettingsCatalogueData;
use App\Deprecated\Settings\Data\ToggleGroupAvailabilityData;
use App\Deprecated\Settings\Enums\GroupAvailability;
use App\Deprecated\Settings\Setting\SettingRegistry;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Http\Pages\Settings\Resolvers\SetupRequiredDataResolver;

/**
 * @extends PageDataResolver<list<SettingsGroupView>>
 */
#[Scoped]
final class SettingsGroupsDataResolver extends PageDataResolver
{
    private const array ORDER = [
        'general',
        'tasks',
        'plans',
        'documents',
        'sequences',
        'memory',
        'reminders',
    ];

    private const string DOMAIN_SWITCH = 'domain_';

    public function __construct(
        private readonly SettingsCatalogue $catalogue,
        private readonly SetupRequiredDataResolver $setup,
    ) {}

    /**
     * @return list<SettingsGroupView>
     */
    protected function resolveValue(): array
    {
        return once($this->read(...));
    }

    /**
     * @return list<SettingsGroupView>
     */
    private function read(): array
    {
        if ($this->setup->resolve()) {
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

    private function viewOf(SettingsCatalogueData $owner, SettingGroupData $group): SettingsGroupView
    {
        $key = $group->identity->key;

        $availability = $group->availability;

        $isSwitched = $availability instanceof ToggleGroupAvailabilityData;

        $isOn = $availability instanceof ToggleGroupAvailabilityData
            && $availability->state === GroupAvailability::Enabled;

        return SettingsGroupView::from([
            'owner' => $owner->owner,
            'revision' => $owner->revision,
            'key' => $key,
            'label' => $group->label,
            'description' => $group->description,
            'isSwitched' => $isSwitched,
            'isOn' => $isOn,
            'items' => $group->settings,
        ]);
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
