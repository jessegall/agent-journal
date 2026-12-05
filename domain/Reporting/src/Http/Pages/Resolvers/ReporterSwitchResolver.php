<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages\Resolvers;

use App\Http\Pages\Resolver;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\EnabledSettingsGroup;
use Domain\Reporting\Http\Pages\Data\ReporterSwitchData;
use Domain\Reporting\Settings\ReporterSettings;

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
        $isOn = $snapshot->group($this->settings->reporter) instanceof EnabledSettingsGroup;

        return new ReporterSwitchData($snapshot->owner, $this->settings->reporter->key(), $snapshot->revision, $isOn);
    }
}
