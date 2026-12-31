<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Terminals\Dto\AccountOption;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Enums\PermissionSkip;
use Domain\Terminals\Enums\StartFolder;
use Domain\Terminals\Enums\StartItem;

/**
 * What a chat can start with and what was chosen of it, read once for one answer: the drivers, the owner's accounts for
 * the chosen driver, its models, efforts and ways to get a waiting message, and the folders. A choice that is no longer offered is
 * replaced by the first one that is.
 */
final readonly class StartOptions
{
    /**
     * What was chosen, with everything that is not offered replaced.
     */
    public StartSelection $chosen;

    /**
     * @param  list<AccountProvider>  $providers  every driver the journal offers
     * @param  AccountProvider  $provider  the chosen driver
     * @param  StartSelection  $given  what was chosen, as the screen sent it
     * @param  list<AccountContract>  $held  the accounts of the driver the journal holds
     * @param  Settings  $settings  what the user set, such as how strong each model is
     * @param  Option<AccountContract>  $local  the owner's account of the driver on the machine
     */
    public function __construct(
        private array $providers,
        public AccountProvider $provider,
        public StartSelection $given,
        private array $held,
        private Settings $settings,
        private Option $local = new None(),
    ) {
        $this->chosen = $this->offeredSelection();
    }

    /**
     * Whether the value is one the item offers.
     */
    public function offers(StartItem $item, string $value): bool
    {
        return in_array($value, $this->keysOf($item), true);
    }

    /**
     * Whether there is a driver to choose: a machine with one program has none.
     */
    public function offersDriverChoice(): bool
    {
        return $this->given->installedDrivers() === [] || count($this->providers) > 1;
    }

    /**
     * The driver, the account and the model that were chosen but are no longer offered.
     *
     * @return list<StartItem>
     */
    public function goneItems(): array
    {
        $items = [StartItem::Driver, StartItem::Account, StartItem::Model];

        return array_values(array_filter($items, $this->isGone(...)));
    }

    /**
     * Whether something was chosen for the item that is no longer offered.
     */
    private function isGone(StartItem $item): bool
    {
        $given = Option::fromArraysValue($this->given->values(), $item->value);
        $kept = Option::fromArraysValue($this->chosen->values(), $item->value);

        return $given->isDefined() && ! $given->isSameAs($kept);
    }

    /**
     * A digest of everything the choices are made from, which changes when a driver, an account, a model or an effort
     * is added or goes.
     */
    public function revision(): string
    {
        $listed = json_encode(array_map($this->keysOf(...), StartItem::cases()), JSON_THROW_ON_ERROR);

        return hash('sha256', $listed);
    }

    /**
     * The choices the screen sends back with a choice, with the digest of what they were made from and the models to go
     * on with when the chosen one does not answer.
     *
     * @return array<string, string>
     */
    public function values(): array
    {
        $values = [
            ...$this->chosen->values(),
            'revision' => $this->revision(),
        ];

        foreach ($this->provider->skipFlagWhen($this->skip()->is(PermissionSkip::On)) as $skipFlag) {
            $values['skipFlag'] = $skipFlag;
        }

        foreach ($this->chosen->model->flatMap($this->provider->models()->find(...)) as $model) {
            $values['otherModels'] = implode(',', $this->provider->models()->keysBesides($model, $this->settings));
        }

        return $values;
    }

    /**
     * The way a waiting message reaches the driver: the one chosen when it is offered, else the one the owner's local
     * account keeps, else the driver's default.
     */
    public function deliveryMethod(): DeliveryMethod
    {
        $kept = $this->local->flatMap(static fn (AccountContract $account): Option => $account->deliveryMethod);
        $keptKey = $kept->map(static fn (DeliveryMethod $method): string => $method->value);
        $offered = array_map(static fn (DeliveryMethod $method): string => $method->value, $this->deliveryMethods());

        return DeliveryMethod::from(self::offeredOrFirst($offered, $this->given->wake->orElse($keptKey)));
    }

    /**
     * The name of the account with the key; none for one that is not offered to this driver any more.
     *
     * @param  string  $key
     * @return Option<string>
     */
    public function findAccountLabel(string $key): Option
    {
        return Option::fromValue(array_column($this->accounts(), 'label', 'key')[$key] ?? null);
    }

    /**
     * Whether the driver can skip its permission questions.
     */
    public function canSkipPermissions(): bool
    {
        return $this->provider->skipPermissionsFlag()->isDefined();
    }

    /**
     * Whether the driver skips its permission questions, in words.
     */
    public function skipLabel(): string
    {
        return $this->skip()->label();
    }

    /**
     * The words for the folder the chat works in.
     */
    public function folderLabel(): string
    {
        return StartFolder::from($this->chosen->folder)->label();
    }

    /**
     * What the item is chosen from.
     *
     * @param  StartItem  $item
     * @return list<TerminalMenuItemData>
     */
    public function optionsOf(StartItem $item): array
    {
        return match ($item) {
            StartItem::Driver => array_map(self::driverOption(...), $this->providers),
            StartItem::Account => array_map(self::accountOption(...), $this->accounts()),
            StartItem::Model => array_map(self::modelOption(...), $this->provider->models()->all()),
            StartItem::Wake => array_map(
                self::deliveryMethodOption(...),
                $this->deliveryMethods(),
            ),
            StartItem::Skip => array_map(self::skipOption(...), PermissionSkip::cases()),
            StartItem::Folder => array_map(
                self::folderOption(...),
                StartFolder::offeredIn($this->given->isGitRepository),
            ),
            StartItem::Effort => array_map(self::effortOption(...), $this->provider->models()->efforts()),
        };
    }

    /**
     * The keys of what the item is chosen from.
     *
     * @param  StartItem  $item
     * @return list<string>
     */
    private function keysOf(StartItem $item): array
    {
        return array_column($this->optionsOf($item), 'key');
    }

    /**
     * The choices with every one that is not offered replaced by the first that is.
     */
    private function offeredSelection(): StartSelection
    {
        $accounts = array_column($this->accounts(), 'key');
        $models = array_map(static fn (DriverModel $model): string => $model->key(), $this->provider->models()->all());

        $efforts = array_map(
            static fn (DriverEffort $effort): string => $effort->key(),
            $this->provider->models()->efforts(),
        );

        $folders = array_column(StartFolder::offeredIn($this->given->isGitRepository), 'value');

        return StartSelection::builder()
            ->driver($this->provider->key())
            ->account(self::offeredOrFirst($accounts, $this->given->account))
            ->model(self::offeredOr($models, $this->provider->models()->terminalStartKey(), $this->given->model))
            ->effort(self::offeredOr($efforts, $this->provider->models()->defaultEffortKey(), $this->given->effort))
            ->wake($this->deliveryMethod()->value)
            ->tabChoices($this->given->tabChoices)
            ->canType($this->given->canType)
            ->skip($this->skip()->value)
            ->name($this->given->name)
            ->installed($this->given->installed)
            ->folder(self::offeredOrFirst($folders, new Some($this->given->folder)))
            ->isGitRepository($this->given->isGitRepository)
            ->build();
    }

    /**
     * Whether the chosen driver can carry on one of its earlier sessions of this folder in a new chat.
     */
    public function resumesSessions(): bool
    {
        return $this->provider->terminalDriver()::resumesSessions();
    }

    /**
     * The owner's accounts for the driver, the one on the machine first, by their id; the machine's login when the owner
     * has none there yet, and only that one when the driver cannot sign in with an account the journal holds.
     *
     * @return list<AccountOption>
     */
    private function accounts(): array
    {
        $fallback = new AccountOption(StartSelection::MACHINE_LOGIN, __('terminals.menus.start.machine_login'));
        $machine = $this->local->map(self::accountOptionOf(...))->getOrElse($fallback);

        if (! $this->provider->terminalDriver()::signsInWithHeldAccounts()) {
            return [$machine];
        }

        return [$machine, ...array_map(self::accountOptionOf(...), $this->held)];
    }

    /**
     * The ways the driver can be prompted in this terminal: typing only where the terminal can type.
     *
     * @return list<DeliveryMethod>
     */
    private function deliveryMethods(): array
    {
        if ($this->given->canType) {
            return $this->provider->deliveryMethods();
        }

        $methods = array_filter($this->provider->deliveryMethods(), self::worksWithoutTyping(...));

        return array_values($methods);
    }

    /**
     * Whether the driver skips its permission questions, on or off: the choice when it is offered, else the first.
     */
    private function skip(): PermissionSkip
    {
        return $this->given->skip
            ->flatMap(static fn (string $skip): Option => Option::fromValue(PermissionSkip::tryFrom($skip)))
            ->getOrElse(PermissionSkip::On);
    }

    /**
     * An account as a key and a name.
     *
     * @param  AccountContract  $account
     * @return AccountOption
     */
    private static function accountOptionOf(AccountContract $account): AccountOption
    {
        return new AccountOption($account->id, $account->label);
    }

    /**
     * Whether the way works in a terminal that cannot type into the driver.
     */
    private static function worksWithoutTyping(DeliveryMethod $method): bool
    {
        return ! $method->needsTyping();
    }

    /**
     * The value when it is among the offered ones, else the first offered one.
     *
     * @param  list<string>  $offered
     * @param  Option<string>  $value
     * @return string
     */
    private static function offeredOrFirst(array $offered, Option $value = new None()): string
    {
        return self::offeredOr($offered, $offered[0], $value);
    }

    /**
     * The value when it is among the offered ones, else the fallback.
     *
     * @param  list<string>  $offered
     * @param  string  $fallback
     * @param  Option<string>  $value
     * @return string
     */
    private static function offeredOr(array $offered, string $fallback, Option $value = new None()): string
    {
        return $value->filter(in_array(?, $offered, true))->getOrElse($fallback);
    }

    /**
     * A driver as an option: its key and its name.
     */
    private static function driverOption(AccountProvider $provider): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($provider->key(), $provider->label());
    }

    /**
     * An account as an option: its id and its name.
     *
     * @param  AccountOption  $account
     * @return TerminalMenuItemData
     */
    private static function accountOption(AccountOption $account): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($account->key, $account->label);
    }

    /**
     * A model as an option, by its key.
     */
    private static function modelOption(DriverModel $model): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($model->key(), $model->key());
    }

    /**
     * An effort as an option, by its key.
     */
    private static function effortOption(DriverEffort $effort): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($effort->key(), $effort->key());
    }

    /**
     * A way to reach the driver as an option: its key and its name.
     */
    private static function deliveryMethodOption(DeliveryMethod $deliveryMethod): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($deliveryMethod->value, $deliveryMethod->label());
    }

    /**
     * A folder as an option: its key, its name and what it does.
     */
    private static function folderOption(StartFolder $folder): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($folder->value, $folder->label())->withLine($folder->line());
    }

    /**
     * Whether permission questions are skipped, as an option: on or off, and its words.
     */
    private static function skipOption(PermissionSkip $choice): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($choice->value, $choice->label());
    }
}
