<?php

declare(strict_types=1);

namespace App\Engine\Drivers\DisposableAgents;

use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Data\SettingChoiceData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Enums\SettingType;
use App\Engine\Settings\SettingDeclaration;
use Closure;
use Illuminate\Container\Container;

/**
 * The account, the model and the effort a user prefers for disposable agents, each chosen by the journal by default.
 */
final readonly class DisposableAgentSettings
{
    /**
     * The setting with the account used before any other.
     */
    private const string ACCOUNT = 'disposable-agents.account';

    /**
     * The setting with the model.
     */
    private const string MODEL = 'disposable-agents.model';

    /**
     * The setting with the effort.
     */
    private const string EFFORT = 'disposable-agents.effort';

    /**
     * The value that leaves a choice to the journal.
     */
    private const string AUTOMATIC = 'automatic';

    public function __construct(private Settings $settings) {}

    /**
     * The three settings as they are declared.
     *
     * @return list<SettingDeclaration>
     */
    public static function declarations(): array
    {
        return [
            self::settingOf(
                self::ACCOUNT,
                __('core.engine.drivers.disposable_agents.settings.account'),
                __('core.engine.drivers.disposable_agents.settings.account_line'),
                self::accounts(...),
                [AccountListEvent::class],
            ),
            self::settingOf(
                self::MODEL,
                __('core.engine.drivers.disposable_agents.settings.model'),
                __('core.engine.drivers.disposable_agents.settings.model_line'),
                self::models(...),
            ),
            self::settingOf(
                self::EFFORT,
                __('core.engine.drivers.disposable_agents.settings.effort'),
                __('core.engine.drivers.disposable_agents.settings.effort_line'),
                self::efforts(...),
            ),
        ];
    }

    /**
     * The id of the account the user prefers, or the word for automatic.
     */
    public function accountId(): string
    {
        return $this->settings->textOf(self::ACCOUNT);
    }

    /**
     * The preferred model when the provider has it, else the provider's cheapest.
     */
    public function modelFor(AccountProvider $provider): DriverModel
    {
        $preferred = $this->settings->textOf(self::MODEL);

        return array_find(
            $provider->models()->all(),
            static fn (DriverModel $model): bool => $model->key() === $preferred,
        ) ?? $provider->models()->cheapest();
    }

    /**
     * The preferred effort when the provider has it, else the provider's lowest.
     */
    public function effortFor(AccountProvider $provider): DriverEffort
    {
        $preferred = $this->settings->textOf(self::EFFORT);

        return array_find(
            $provider->models()->efforts(),
            static fn (DriverEffort $effort): bool => $effort->key() === $preferred,
        ) ?? $provider->models()->lowestEffort();
    }

    /**
     * A setting of disposable agents that holds one of the choices, automatic until the user takes another.
     *
     * @param  string  $key
     * @param  string  $label
     * @param  string  $line
     * @param  Closure(): list<SettingChoiceData>  $choices
     * @param  list<class-string>  $reloadSignals
     * @return SettingDeclaration
     */
    private static function settingOf(
        string $key,
        string $label,
        string $line,
        Closure $choices,
        array $reloadSignals = [],
    ): SettingDeclaration {
        return new SettingDeclaration(
            $key,
            $label,
            $line,
            SettingGroup::DisposableAgents,
            SettingType::Choice,
            self::AUTOMATIC,
            choices: $choices,
            reloadSignals: $reloadSignals,
        );
    }

    /**
     * Automatic and each account every user may use.
     *
     * @return list<SettingChoiceData>
     */
    private static function accounts(): array
    {
        $accounts = Account::query()->held()->allowedForAllUsers()->newestFirst()->get()
            ->filter(static fn (Account $account): bool => self::canAnswer($account->provider));

        return [self::automatic(), ...$accounts->map(self::accountChoiceOf(...))];
    }

    /**
     * Automatic and the models of every provider.
     *
     * @return list<SettingChoiceData>
     */
    private static function models(): array
    {
        $choices = [self::automatic()];

        foreach (self::providers() as $provider) {
            foreach ($provider->models()->all() as $model) {
                $choices[] = SettingChoiceData::of($model->key(), "{$model->label()} · {$provider->label()}");
            }
        }

        return $choices;
    }

    /**
     * Automatic and the efforts of every provider, each once.
     *
     * @return list<SettingChoiceData>
     */
    private static function efforts(): array
    {
        $choices = [];

        foreach (self::providers() as $provider) {
            foreach ($provider->models()->efforts() as $effort) {
                $choices[$effort->key()] = SettingChoiceData::of($effort->key(), $effort->label());
            }
        }

        return [self::automatic(), ...array_values($choices)];
    }

    /**
     * Every provider whose driver can answer one prompt.
     *
     * @return list<AccountProvider>
     */
    private static function providers(): array
    {
        $providers = Container::getInstance()->make(PresentProviders::class)->named();

        return array_values(array_filter($providers, self::canAnswer(...)));
    }

    /**
     * Whether a driver of the provider can answer one prompt.
     */
    private static function canAnswer(AccountProvider $provider): bool
    {
        return Container::getInstance()->make(DriverRegistry::class)->disposableFor($provider)->isDefined();
    }

    /**
     * The choice that leaves it to the journal.
     */
    private static function automatic(): SettingChoiceData
    {
        return SettingChoiceData::of(self::AUTOMATIC, __('core.engine.drivers.disposable_agents.settings.automatic'));
    }

    /**
     * The choice of one account, by its name and provider.
     */
    private static function accountChoiceOf(Account $account): SettingChoiceData
    {
        return SettingChoiceData::of($account->id, "{$account->label} · {$account->provider->label()}");
    }
}
