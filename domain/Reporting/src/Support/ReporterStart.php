<?php

declare(strict_types=1);

namespace Domain\Reporting\Support;

use App\Accounts\AccountList;
use App\Accounts\Resources\AccountResource;
use App\Agents\Dtos\AgentStart;
use App\Agents\Dtos\AgentStartConfiguration;
use App\Drivers\DriverKey;
use App\Drivers\DriverService;
use App\Sessions\Data\ProfileBase;
use App\Settings\Contracts\EnabledSettingsGroup as EnabledGroupValues;
use App\Settings\Contracts\SettingsSource;
use App\Settings\DisabledSettingsGroup;
use App\Settings\EnabledSettingsGroup;
use App\Support\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Domain\Reporting\Exceptions\ReporterUnavailable;
use Domain\Reporting\Resolvers\StartedRunResolver;
use Domain\Reporting\Settings\ReporterConfiguration;
use PhpOption\Option;

/**
 * What the next reporter starts with, read from the reporter's settings: the provider, its signed-in account, the
 * model chosen there, and the window since the last report.
 */
final readonly class ReporterStart
{
    public const string AGENT_NAME = 'Reporter';

    public function __construct(
        private ReporterConfiguration $settings,
        private SettingsSource $values,
        private AccountList $accounts,
        private DriverService $drivers,
        private ServerClock $clock,
    ) {}

    /**
     * Whether the reporter is on, has an account among these to run on, and no run began within the interval.
     *
     * @param  iterable<AccountResource>  $accounts  the accounts the handler read, in their listed order
     */
    public function isDue(iterable $accounts): bool
    {
        $group = $this->values->group($this->settings->reporter);

        if (! self::isReporterEnabled($group)) {
            return false;
        }

        $intervalStart = $this->intervalStart($group);
        $hasStarted = StartedRunResolver::since($intervalStart)->resolve();

        $provider = $this->providerOf($group);
        $account = $this->accounts->startAccountAmong($accounts, $provider);

        return $account->isDefined() && ! $hasStarted;
    }

    /**
     * The window the next report covers: from where the newest report's window ended, or the start of the interval.
     *
     * @param  Option<CarbonImmutable>  $newestWindowEnd
     *
     * @throws ReporterUnavailable when the reporter is off
     */
    public function window(Option $newestWindowEnd): ReporterWindow
    {
        $firstStart = $this->intervalStart($this->enabled());
        $from = $newestWindowEnd->getOrElse($firstStart);

        return new ReporterWindow($from, $this->clock->now());
    }

    /**
     * @param  iterable<AccountResource>  $accounts  the accounts the handler read, in their listed order
     *
     * @throws ReporterUnavailable when the reporter is off, or its provider has no signed-in account
     */
    public function agent(iterable $accounts): AgentStart
    {
        $group = $this->enabled();
        $provider = $this->providerOf($group);
        $found = $this->accounts->startAccountAmong($accounts, $provider);

        if ($found->isEmpty()) {
            throw ReporterUnavailable::noAccount($provider);
        }

        $account = $found->get();
        $model = $group->string($this->settings->modelByProvider[$provider->key]);
        $driver = $this->drivers->containerDriver($provider);

        return new AgentStart(
            name: self::AGENT_NAME,
            configuration: new AgentStartConfiguration(
                driver: $provider,
                accountId: $account->id,
                model: $model,
                effort: $account->startEffort ?? $driver->defaultEffort(),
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

    private function intervalStart(EnabledSettingsGroup $group): CarbonImmutable
    {
        $hours = (int) $group->choice($this->settings->intervalHours);

        return $this->clock->now()->subHours($hours);
    }
}
