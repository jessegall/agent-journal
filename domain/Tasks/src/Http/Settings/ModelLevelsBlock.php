<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Data\PageComponentData;
use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Events\SettingEvent;
use App\Http\Pages\Contracts\DomainSettingsBlock;
use Domain\Tasks\Data\ModelLevelData;
use Domain\Tasks\Data\ModelLevelDriverData;
use Domain\Tasks\Data\ModelLevelsData;
use Domain\Tasks\Enums\TaskComplexity;
use Override;

/**
 * The level and the reach of each model a task may go to, for the drivers somebody is signed in to, above the settings of tasks.
 */
final readonly class ModelLevelsBlock implements DomainSettingsBlock
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private AccountsApi $accounts,
        private Settings $settings,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function component(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/settings/ModelLevels');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): Option
    {
        $signedIn = $this->signedInProviders();

        if ($signedIn === []) {
            return new None();
        }

        $words = array_map(static fn (TaskComplexity $one): string => $one->label(), TaskComplexity::cases());

        return new Some(ModelLevelsData::from([
            'drivers' => array_map($this->driverOf(...), $signedIn),
            'words' => $words,
        ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        return [SettingEvent::class, AccountListEvent::class];
    }

    /**
     * The providers somebody is signed in to, in the order they are listed.
     *
     * @return list<AccountProvider>
     */
    private function signedInProviders(): array
    {
        $accounts = $this->accounts->findMany(AccountFilters::readyFor($this->current->actor()->actorId()));
        $keys = [];

        foreach ($accounts as $account) {
            $keys[$account->provider->key()] = true;
        }

        return array_values(array_filter(
            $this->providers->all(),
            static fn (AccountProvider $provider): bool => isset($keys[$provider->key()]),
        ));
    }

    /**
     * The level settings of the provider's models.
     */
    private function driverOf(AccountProvider $provider): ModelLevelDriverData
    {
        $levels = array_map($this->levelOf(...), $provider->models()->leveled());

        return ModelLevelDriverData::from([
            'driver' => $provider->label(),
            'mark' => $provider->mark(),
            'levels' => $levels,
        ]);
    }

    /**
     * The two settings of the model, as they stand.
     */
    private function levelOf(DriverModel $model): ModelLevelData
    {
        [$from, $upTo] = $this->settings->of([$model->levelSetting(), $model->reachSetting()]);

        return ModelLevelData::from([
            'from' => $from,
            'upTo' => $upTo,
        ]);
    }
}
