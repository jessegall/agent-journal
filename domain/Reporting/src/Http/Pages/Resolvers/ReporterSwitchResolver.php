<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages\Resolvers;

use App\Http\Pages\Resolver;
use App\Settings\Contracts\EnabledSettingsGroup;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\DisabledSettingsGroup;
use Domain\Reporting\Http\Pages\Data\ReporterSwitchData;
use Domain\Reporting\Settings\ReporterSettings;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<ReporterSwitchData>
 */
final class ReporterSwitchResolver extends Resolver
{
    public function __construct(
        private readonly SettingsRepository $values,
        private readonly ReporterSettings $settings,
    ) {}

    public function resolve(): ReporterSwitchData
    {
        $snapshot = $this->values->snapshot($this->settings);
        $group = $snapshot->group($this->settings->reporter);

        return ReporterSwitchData::from([
            'owner' => $snapshot->owner,
            'group' => $this->settings->reporter->key(),
            'revision' => $snapshot->revision,
            'isOn' => $group instanceof EnabledSettingsGroup,
            'intervalHours' => $this->intervalOf($group),
        ]);
    }

    /**
     * How often reports come while they are on; a switched-off group holds no values to read.
     */
    private function intervalOf(EnabledSettingsGroup|DisabledSettingsGroup $group): int|Optional
    {
        if ($group instanceof DisabledSettingsGroup) {
            return Optional::create();
        }

        return (int) $group->choice($this->settings->intervalHours);
    }
}
