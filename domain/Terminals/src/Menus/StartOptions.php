<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Terminals\Dto\StartSelection;

/**
 * What a chat can start with and what was chosen of it, read once for one answer: the drivers, the owner's accounts for
 * the chosen driver, its models, efforts and ways to get a waiting message, and the folders. A choice that is no longer offered is
 * replaced by the first one that is.
 */
final readonly class StartOptions
{
    /**
     * The items that are chosen from a list.
     */
    public const array ITEMS = ['driver', 'account', 'model', 'effort', 'wake', 'skip', 'folder'];

    /**
     * The folder choice that gives the agent a copy of the project's folder to work in.
     */
    public const string COPY = 'copy';

    /**
     * Whether the driver skips its permission questions: on first, as on is recommended and starts every chat.
     */
    private const array SKIP_CHOICES = ['on', 'off'];

    /**
     * The key of the account item when the owner has no account for the driver yet: the login the driver has on the
     * machine.
     */
    private const string MACHINE_LOGIN = 'local';

    /**
     * What was chosen, with everything that is not offered replaced.
     */
    public StartSelection $chosen;

    /**
     * @param  list<AccountProvider>  $providers  every driver the journal offers
     * @param  AccountProvider  $provider  the chosen driver
     * @param  StartSelection  $given  what was chosen, as the screen sent it
     * @param  array<int, Account>  $held  the accounts of the driver the journal holds
     * @param  Option<Account>  $local  the owner's account of the driver on the machine
     */
    public function __construct(
        private array $providers,
        public AccountProvider $provider,
        public StartSelection $given,
        private array $held,
        private Option $local = new None(),
    ) {
        $this->chosen = $this->offeredSelection();
    }

    /**
     * Whether the value is one the item offers.
     */
    public function offers(string $item, string $value): bool
    {
        return in_array($value, $this->keysOf($item), true);
    }

    /**
     * The driver, the account and the model that were chosen but are no longer offered.
     *
     * @return list<string>
     */
    public function goneItems(): array
    {
        return array_values(array_filter(['driver', 'account', 'model'], $this->isGone(...)));
    }

    /**
     * Whether something was chosen for the item that is no longer offered.
     */
    private function isGone(string $item): bool
    {
        $given = Option::fromArraysValue($this->given->values(), $item);
        $kept = Option::fromArraysValue($this->chosen->values(), $item);

        return $given->isDefined() && ! $given->isSameAs($kept);
    }

    /**
     * A digest of everything the choices are made from, which changes when a driver, an account, a model or an effort
     * is added or goes.
     */
    public function revision(): string
    {
        $listed = json_encode(array_map($this->keysOf(...), self::ITEMS), JSON_THROW_ON_ERROR);

        return hash('sha256', $listed);
    }

    /**
     * The choices the screen sends back with a choice, with the digest of what they were made from.
     *
     * @return array<string, string>
     */
    public function values(): array
    {
        $values = [
            ...$this->chosen->values(),
            'revision' => $this->revision(),
        ];

        foreach ($this->provider->skipFlagWhen($this->skip() === 'on') as $skipFlag) {
            $values['skipFlag'] = $skipFlag;
        }

        return $values;
    }

    /**
     * The way a waiting message reaches the driver: the one chosen when it is offered, else the one the owner's local
     * account keeps, else the driver's default.
     */
    public function deliveryMethod(): DeliveryMethod
    {
        $kept = $this->local->flatMap(static fn (Account $account): Option => $account->delivery_method);
        $keptKey = $kept->map(static fn (DeliveryMethod $method): string => $method->value);
        $offered = array_map(static fn (DeliveryMethod $method): string => $method->value, $this->deliveryMethods());

        return DeliveryMethod::from(self::offeredOrFirst($offered, $this->given->wake->orElse($keptKey)));
    }

    /**
     * The name of the account with the key.
     */
    public function accountLabel(string $key): string
    {
        return array_column($this->accounts(), 'label', 'key')[$key];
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
        return self::skipLabelOf($this->skip());
    }

    /**
     * The words for the folder the chat works in.
     */
    public function folderLabel(): string
    {
        return self::folderLabelOf($this->chosen->folder);
    }

    /**
     * What the item is chosen from.
     *
     * @param  string  $item
     * @return list<TerminalMenuItemData>
     */
    public function optionsOf(string $item): array
    {
        return match ($item) {
            'driver' => array_map(self::driverOption(...), $this->providers),
            'account' => array_map(self::accountOption(...), $this->accounts()),
            'model' => array_map(self::modelOption(...), $this->provider->models()),
            'wake' => array_map(
                self::deliveryMethodOption(...),
                $this->deliveryMethods(),
            ),
            'skip' => array_map(self::skipOption(...), self::SKIP_CHOICES),
            'folder' => array_map(self::folderOption(...), self::folderKeysOf($this->given->isGitRepository)),
            default => array_map(self::effortOption(...), $this->provider->efforts()),
        };
    }

    /**
     * The keys of what the item is chosen from.
     *
     * @param  string  $item
     * @return list<string>
     */
    private function keysOf(string $item): array
    {
        return array_column($this->optionsOf($item), 'key');
    }

    /**
     * The choices with every one that is not offered replaced by the first that is.
     */
    private function offeredSelection(): StartSelection
    {
        $accounts = array_column($this->accounts(), 'key');
        $models = array_map(static fn (DriverModel $model): string => $model->key(), $this->provider->models());
        $efforts = array_map(static fn (DriverEffort $effort): string => $effort->key(), $this->provider->efforts());
        $folder = new Some($this->given->folder);

        return StartSelection::builder()
            ->driver($this->provider->key())
            ->account(self::offeredOrFirst($accounts, $this->given->account))
            ->model(self::offeredOrFirst($models, $this->given->model))
            ->effort(self::offeredOr($efforts, $this->provider->defaultEffort()->key(), $this->given->effort))
            ->wake($this->deliveryMethod()->value)
            ->tabChoices($this->given->tabChoices)
            ->canType($this->given->canType)
            ->skip($this->skip())
            ->name($this->given->name)
            ->folder(self::offeredOrFirst(self::folderKeysOf($this->given->isGitRepository), $folder))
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
     * @return list<array{key: string, label: string}>
     */
    private function accounts(): array
    {
        $machine = $this->local->map(self::accountOptionOf(...))->getOrElse([
            'key' => self::MACHINE_LOGIN,
            'label' => __('terminals.menus.start.machine_login'),
        ]);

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
    private function skip(): string
    {
        return self::offeredOrFirst(self::SKIP_CHOICES, $this->given->skip);
    }

    /**
     * An account as a key and a name.
     *
     * @param  Account  $account
     * @return array{key: string, label: string}
     */
    private static function accountOptionOf(Account $account): array
    {
        return [
            'key' => (string) $account->getKey(),
            'label' => $account->label,
        ];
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
     * The folders a chat can work in: this one, and a separate copy of it where the folder is in a git repository.
     *
     * @param  bool  $isGit
     * @return list<string>
     */
    private static function folderKeysOf(bool $isGit): array
    {
        if ($isGit) {
            return ['here', self::COPY];
        }

        return ['here'];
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
     * @param  array{key: string, label: string}  $account
     * @return TerminalMenuItemData
     */
    private static function accountOption(array $account): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($account['key'], $account['label']);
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
    private static function folderOption(string $folder): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($folder, self::folderLabelOf($folder))->withLine(self::folderLineOf($folder));
    }

    /**
     * The line that says what working in this folder or in a separate copy does.
     */
    private static function folderLineOf(string $folder): string
    {
        return match ($folder) {
            self::COPY => __('terminals.menus.start.folder_copy_line'),
            default => __('terminals.menus.start.folder_here_line'),
        };
    }

    /**
     * Whether permission questions are skipped, as an option: on or off, and its words.
     */
    private static function skipOption(string $choice): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($choice, self::skipLabelOf($choice));
    }

    /**
     * The words for working in this folder or in a separate copy.
     */
    private static function folderLabelOf(string $folder): string
    {
        return match ($folder) {
            self::COPY => __('terminals.menus.start.folder_copy'),
            default => __('terminals.menus.start.folder_here'),
        };
    }

    /**
     * The words for skipping permission questions or not: on is the recommended one.
     */
    private static function skipLabelOf(string $choice): string
    {
        return match ($choice) {
            'on' => __('terminals.menus.start.skip_on'),
            default => __('terminals.menus.start.skip_off'),
        };
    }
}
