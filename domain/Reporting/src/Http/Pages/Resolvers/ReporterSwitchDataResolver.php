<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Settings\Contracts\EnabledSettingsGroup;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\DisabledSettingsGroup;
use Domain\Reporting\Http\Pages\Data\ReporterSwitchData;
use Domain\Reporting\Settings\ReporterConfiguration;
use Illuminate\Container\Attributes\Scoped;
use Spatie\LaravelData\Optional;

/**
 * @extends PageDataResolver<ReporterSwitchData>
 */
#[Scoped]
final class ReporterSwitchDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly SettingsRepository $values,
        private readonly ReporterConfiguration $settings,
    ) {}

    protected function resolveValue(): ReporterSwitchData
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
        if (self::isReporterDisabled($group)) {
            return Optional::create();
        }

        return (int) $group->choice($this->settings->intervalHours);
    }

    /**
     * @phpstan-assert-if-true DisabledSettingsGroup $group
     */
    private static function isReporterDisabled(EnabledSettingsGroup|DisabledSettingsGroup $group): bool
    {
        return $group instanceof DisabledSettingsGroup;
    }
}
