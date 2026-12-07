<?php

declare(strict_types=1);

namespace Domain\Reporting\Support;

use App\Accounts\AccountList;
use App\Accounts\Models\Account;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Sessions\Data\ProfileBase;
use App\Settings\Contracts\EnabledSettingsGroup as EnabledGroupValues;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\DisabledSettingsGroup;
use App\Settings\EnabledSettingsGroup;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Domain\Reporting\Exceptions\ReporterUnavailable;
use Domain\Reporting\Resolvers\ReporterRunResolver;
use Domain\Reporting\Settings\ReporterConfiguration;

/**
 * What the next reporter starts with, read from the reporter's settings: the provider, its signed-in account, the
 * model chosen there, and the window since the last report.
 */
final readonly class ReporterStart
{
    public const string AGENT_NAME = 'Reporter';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ReporterRunResolver $run,

        // ----------[ Dependencies ]----------

        private ReporterConfiguration $settings,
        private SettingsRepository $values,
        private AccountList $accounts,
        private DriverService $drivers,
        private ServerClock $clock,

    ) {}

    /**
     * Whether the reporter is on, has an account to run on, and no run began within the interval.
     */
    public function isDue(): bool
    {
        $group = $this->values->group($this->settings->reporter);

        if (! self::isReporterEnabled($group)) {
            return false;
        }

        return $this->accountOn($group) !== null && ! $this->run->hasStartedSince($this->intervalStart($group))->resolve();
    }

    /**
     * @throws ReporterUnavailable when the reporter is off
     */
    public function window(): ReporterWindow
    {
        $from = $this->run->nextWindowStart($this->intervalStart($this->enabled()))->resolve();

        return new ReporterWindow($from, $this->clock->now());
    }

    /**
     * @throws ReporterUnavailable when the reporter is off, or its provider has no signed-in account
     */
    public function agent(): AgentStart
    {
        $group = $this->enabled();
        $provider = $this->providerOf($group);
        $account = $this->accountOn($group) ?? throw ReporterUnavailable::noAccount($provider);
        $model = $group->string($this->settings->modelByProvider[$provider->key]);
        $driver = $this->drivers->containerDriver($provider);

        return new AgentStart(
            name: self::AGENT_NAME,
            configuration: new AgentStartConfiguration(
                driver: $provider,
                accountId: $account->id,
                model: $model,
                effort: $account->start_effort ?? $driver->defaultEffort(),
            ),
            profileKey: ProfileBase::reporter()->key,
        );
    }

    /**
     * @throws ReporterUnavailable when the reporter is off
     */
    private function enabled(): EnabledSettingsGroup
    {
        $group = $this->values->group($this->settings->reporter);

        if (! self::isReporterEnabled($group)) {
            throw ReporterUnavailable::off();
        }

        return $group;
    }

    /** @phpstan-assert-if-true EnabledSettingsGroup $group */
    private static function isReporterEnabled(EnabledGroupValues|DisabledSettingsGroup $group): bool
    {
        return $group instanceof EnabledSettingsGroup;
    }

    private function providerOf(EnabledSettingsGroup $group): DriverKey
    {
        $provider = (string) $group->choice($this->settings->provider);

        return DriverKey::fromString($provider);
    }

    private function accountOn(EnabledSettingsGroup $group): Account|null
    {
        return $this->accounts->startAccountOf($this->providerOf($group));
    }

    private function intervalStart(EnabledSettingsGroup $group): CarbonImmutable
    {
        $hours = (int) $group->choice($this->settings->intervalHours);

        return $this->clock->now()->subHours($hours);
    }
}
