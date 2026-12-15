<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Enums\WakeWay;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dtos\StartSelection;
use Domain\Terminals\Dtos\StartSettings;
use Domain\Terminals\Http\Requests\StartMenuRequest;
use Illuminate\Container\Attributes\Config;
use PhpOption\Option;

/**
 * Reads the start screen of a linked folder's project and the lists its items are chosen from: the programs the providers
 * offer, the owner's accounts for the program, and the program's models and efforts. A choice that is no longer offered
 * is replaced by the first one that is.
 */
final readonly class StartMenuReader
{
    /**
     * The items of the start screen that are chosen from a list.
     */
    public const array CHOSEN_ITEMS = [
        'program',
        'account',
        'model',
        'effort',
        'wake',
    ];

    /**
     * The key of the account item when the owner has no account for the program yet: the login the program has on the
     * machine.
     */
    private const string MACHINE_LOGIN = 'local';

    public function __construct(
        private AccountProviderRegistry $providers,
        private StartMenuTabReader $tabs,
        #[Config('app.name')]
        private string $journalName,
    ) {}

    /**
     * The start screen of the project with the choices, each replaced by the first offered one when it is not offered.
     */
    public function startMenuOf(Project $project, StartSelection $selection): StartMenu
    {
        return new StartMenu($this->settingsOf($project, $selection));
    }

    /**
     * The start screen of the project opened again because the journal did not register the chat, with a notice that says
     * so.
     */
    public function unregisteredMenuOf(Project $project, StartSelection $selection): StartMenu
    {
        $title = __('terminals.menus.start.not_registered.title');
        $text = __('terminals.menus.start.not_registered.text');
        $notice = PageNoticeData::of(Icon::Terminal, $title, $text);

        $settings = $this->settingsOf($project, $selection)->withNotice(StartMenuRequest::NOT_REGISTERED, $notice);

        return new StartMenu($settings);
    }

    /**
     * Everything the start screen shows for the choices.
     */
    private function settingsOf(Project $project, StartSelection $selection): StartSettings
    {
        $resolved = $this->resolved($project, $selection);
        $values = $this->valuesOf($project, $resolved);
        $choiceItems = $this->choiceItemsOf($project, $resolved);
        $tabItems = $this->tabs->startItemsOf($project, $resolved);
        $notices = $this->noticesOf($selection, $resolved);

        return StartSettings::from([
            'journalName' => $this->journalName,
            'projectName' => $project->name,
            'choiceItems' => [
                ...$choiceItems,
                ...$tabItems,
            ],
            'keys' => self::startKeys(),
            'notices' => $notices,
            'values' => $values,
            'refreshValues' => $selection->values(),
        ]);
    }

    /**
     * The list an item of the start screen is chosen from, with the current choice marked.
     */
    public function choiceMenuOf(Project $project, StartSelection $selection, string $item): StartChoiceMenu
    {
        $resolved = $this->resolved($project, $selection);
        $options = $this->markedOptionsOf($project, $resolved, $item);
        $line = "{$this->journalName} · {$project->name}";
        $chosen = $this->valuesOf($project, $resolved);
        $heading = self::headingOf($item);
        $hint = self::hintOf($item);

        return new StartChoiceMenu(
            $item,
            $heading,
            $line,
            $options,
            $hint,
            self::choiceKeys(),
            $chosen,
        );
    }

    /**
     * The choices after the item took the value; what depends on a new program goes back to that program's first options.
     */
    public function chosen(Project $project, StartSelection $selection, string $item, string $value): StartSelection
    {
        $changed = $selection->with($item, $value);

        return $this->resolved($project, $changed);
    }

    /**
     * Whether the value is one the item offers for these choices.
     */
    public function isOffered(Project $project, StartSelection $selection, string $item, string $value): bool
    {
        $resolved = $this->resolved($project, $selection);
        $keys = array_column($this->optionsOf($project, $resolved, $item), 'key');

        return in_array($value, $keys, true);
    }

    /**
     * A digest of everything the choices are made from, which changes when a program, an account, a model or an effort
     * is added or goes.
     */
    public function revisionOf(Project $project, StartSelection $selection): string
    {
        $resolved = $this->resolved($project, $selection);
        $keys = array_map(fn (string $item): array => array_column($this->optionsOf($project, $resolved, $item), 'key'), self::CHOSEN_ITEMS);
        $listed = json_encode($keys, JSON_THROW_ON_ERROR);

        return hash('sha256', $listed);
    }

    /**
     * The choices with every one that is not offered replaced by the first that is.
     */
    public function resolved(Project $project, StartSelection $selection): StartSelection
    {
        $provider = $this->providerOf($selection->program);
        $accounts = array_column($this->accountOptionsOf($project, $provider), 'key');
        $models = array_map(static fn (DriverModel $model): string => $model->key(), $provider->models());
        $efforts = array_map(static fn (DriverEffort $effort): string => $effort->key(), $provider->efforts());

        return StartSelection::from([
            'program' => $provider->key(),
            'account' => self::offeredOrFirst($selection->account, $accounts),
            'model' => self::offeredOrFirst($selection->model, $models),
            'effort' => self::offeredOrFirst($selection->effort, $efforts),
            'wake' => $this->wakeWayOf($project, $provider, $selection),
            'tabChoices' => $selection->tabChoices,
        ]);
    }

    /**
     * The provider of the key, or the first provider when no provider has it.
     */
    private function providerOf(string $key): AccountProvider
    {
        $isOffered = in_array($key, $this->providers->keys(), true);

        if ($isOffered) {
            return $this->providers->of($key);
        }

        return $this->providers->all()[0];
    }

    /**
     * The choices the screen sends back with a choice, with the digest of what they were made from.
     *
     * @param  Project  $project
     * @param  StartSelection  $resolved
     * @return array<string, string>
     */
    public function valuesOf(Project $project, StartSelection $resolved): array
    {
        return [
            ...$resolved->values(),
            'revision' => $this->revisionOf($project, $resolved),
        ];
    }

    /**
     * The item of the terminal settings with the way a waiting message reaches the program.
     */
    public function wakeItemOf(Project $project, StartSelection $selection): ListPageItemData
    {
        $resolved = $this->resolved($project, $selection);
        $wakeWay = WakeWay::from($resolved->wake);

        return ListPageItemData::of('wake', __('terminals.menus.start.wake'), Icon::Terminal, '')->withLine($wakeWay->label());
    }

    /**
     * The items of the start screen with what a new chat starts with.
     *
     * @param  Project  $project
     * @param  StartSelection  $resolved
     * @return list<ListPageItemData>
     */
    public function choiceItemsOf(Project $project, StartSelection $resolved): array
    {
        $provider = $this->providers->of($resolved->program);
        $accounts = $this->accountOptionsOf($project, $provider);
        $account = self::labelOfKey($accounts, $resolved->account);

        return [
            ListPageItemData::of('program', __('terminals.menus.start.program'), Icon::Terminal, '')->withLine($provider->label()),
            ListPageItemData::of('account', __('terminals.menus.start.account'), Icon::Terminal, '')->withLine($account),
            ListPageItemData::of('model', __('terminals.menus.start.model'), Icon::Terminal, '')->withLine($resolved->model),
            ListPageItemData::of('effort', __('terminals.menus.start.effort'), Icon::Terminal, '')->withLine($resolved->effort),
            ListPageItemData::of('folder', __('terminals.menus.start.folder'), Icon::Terminal, '')->withLine(__('terminals.menus.start.this_folder')),
        ];
    }

    /**
     * A notice for each choice that was given but is no longer offered; an effort is replaced without one.
     *
     * @param  StartSelection  $selection
     * @param  StartSelection  $resolved
     * @return list<PageNoticeData>
     */
    private function noticesOf(StartSelection $selection, StartSelection $resolved): array
    {
        $notices = [];

        foreach ([
            'program',
            'account',
            'model',
        ] as $item) {
            $given = $selection->values()[$item];
            $isGone = $given !== '' && $given !== $resolved->values()[$item];

            if ($isGone) {
                $title = self::goneTitleOf($item);
                $text = __('terminals.menus.start.gone.choose_again');

                $notices[] = PageNoticeData::of(Icon::Terminal, $title, $text);
            }
        }

        return $notices;
    }

    /**
     * What the item is chosen from for these choices.
     *
     * @param  Project  $project
     * @param  StartSelection  $resolved
     * @param  string  $item
     * @return list<ListPageItemData>
     */
    private function optionsOf(Project $project, StartSelection $resolved, string $item): array
    {
        $provider = $this->providers->of($resolved->program);

        return match ($item) {
            'program' => array_map(self::programOption(...), $this->providers->all()),
            'account' => array_map(self::accountOption(...), $this->accountOptionsOf($project, $provider)),
            'model' => array_map(self::modelOption(...), $provider->models()),
            'wake' => array_map(self::wakeWayOption(...), $provider->wakeWays()),
            default => array_map(self::effortOption(...), $provider->efforts()),
        };
    }

    /**
     * The owner's accounts for the program, the one on the machine first, by their id; the machine's login when the owner
     * has none there yet.
     *
     * @param  Project  $project
     * @param  AccountProvider  $provider
     * @return list<array{key: string, label: string}>
     */
    private function accountOptionsOf(Project $project, AccountProvider $provider): array
    {
        $local = Account::query()->localOf($project->actor_id, $provider)->option();
        $held = Account::query()->heldFor($provider)->newestFirst()->get()->all();

        $machine = $local->map(self::accountOptionOf(...))->getOrElse([
            'key' => self::MACHINE_LOGIN,
            'label' => __('terminals.menus.start.machine_login'),
        ]);

        return [
            $machine,
            ...array_map(self::accountOptionOf(...), $held),
        ];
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
     * The label of the option with the key.
     *
     * @param  list<array{key: string, label: string}>  $options
     * @param  string  $key
     * @return string
     */
    private static function labelOfKey(array $options, string $key): string
    {
        $labels = array_column($options, 'label', 'key');

        return $labels[$key];
    }

    /**
     * The way to reach the program: the one chosen when it is offered, else the one the owner's local account keeps, else
     * the program's default.
     */
    private function wakeWayOf(Project $project, AccountProvider $provider, StartSelection $selection): string
    {
        $offered = array_map(static fn (WakeWay $wakeWay): string => $wakeWay->value, $provider->wakeWays());
        $local = Account::query()->localOf($project->actor_id, $provider)->option();
        $keptWakeWay = $local->flatMap(static fn (Account $account): Option => $account->wake_way);
        $kept = $keptWakeWay->map(static fn (WakeWay $wakeWay): string => $wakeWay->value);
        $given = Option::fromValue($selection->wake)->filter(static fn (string $wake): bool => $wake !== '');
        $wake = $given->orElse($kept)->getOrElse($offered[0]);

        return self::offeredOrFirst($wake, $offered);
    }

    /**
     * The value when it is among the offered ones, else the first offered one.
     *
     * @param  string  $value
     * @param  list<string>  $offered
     * @return string
     */
    private static function offeredOrFirst(string $value, array $offered): string
    {
        $isOffered = in_array($value, $offered, true);

        if ($isOffered) {
            return $value;
        }

        return $offered[0];
    }

    /**
     * What the item is chosen from, with its current choice marked.
     *
     * @param  Project  $project
     * @param  StartSelection  $resolved
     * @param  string  $item
     * @return list<ListPageItemData>
     */
    private function markedOptionsOf(Project $project, StartSelection $resolved, string $item): array
    {
        $current = $resolved->values()[$item];
        $options = $this->optionsOf($project, $resolved, $item);

        return self::markedOptions($options, $current);
    }

    /**
     * Each option marked as the current choice or as one that can be chosen.
     *
     * @param  list<ListPageItemData>  $options
     * @param  string  $current
     * @return list<ListPageItemData>
     */
    private static function markedOptions(array $options, string $current): array
    {
        $marked = [];

        foreach ($options as $option) {
            $marked[] = self::markedOption($option, $current);
        }

        return $marked;
    }

    /**
     * The option marked as the current choice or as one that can be chosen.
     */
    private static function markedOption(ListPageItemData $option, string $current): ListPageItemData
    {
        $isCurrent = $option->key === $current;

        if ($isCurrent) {
            return $option->withLine(__('terminals.menus.choice.current'));
        }

        return $option->withLine(__('terminals.menus.choice.available'));
    }

    /**
     * A program as an option: its key and its name.
     */
    private static function programOption(AccountProvider $provider): ListPageItemData
    {
        return ListPageItemData::of($provider->key(), $provider->label(), Icon::Terminal, '');
    }

    /**
     * An account as an option: its id and its name.
     *
     * @param  array{key: string, label: string}  $account
     * @return ListPageItemData
     */
    private static function accountOption(array $account): ListPageItemData
    {
        return ListPageItemData::of($account['key'], $account['label'], Icon::Terminal, '');
    }

    /**
     * A model as an option, by its key.
     */
    private static function modelOption(DriverModel $model): ListPageItemData
    {
        return ListPageItemData::of($model->key(), $model->key(), Icon::Terminal, '');
    }

    /**
     * A way to reach the program as an option: its key and its name.
     */
    private static function wakeWayOption(WakeWay $wakeWay): ListPageItemData
    {
        return ListPageItemData::of($wakeWay->value, $wakeWay->label(), Icon::Terminal, '');
    }

    /**
     * An effort as an option, by its key.
     */
    private static function effortOption(DriverEffort $effort): ListPageItemData
    {
        return ListPageItemData::of($effort->key(), $effort->key(), Icon::Terminal, '');
    }

    /**
     * The title of an item's list.
     */
    private static function headingOf(string $item): string
    {
        return match ($item) {
            'program' => __('terminals.menus.choice.program.title'),
            'account' => __('terminals.menus.choice.account.title'),
            'model' => __('terminals.menus.choice.model.title'),
            'wake' => __('terminals.menus.choice.wake.title'),
            default => __('terminals.menus.choice.effort.title'),
        };
    }

    /**
     * The line under an item's list about what follows from the choice.
     */
    private static function hintOf(string $item): string
    {
        return match ($item) {
            'program' => __('terminals.menus.choice.program.hint'),
            'account' => __('terminals.menus.choice.account.hint'),
            'model' => __('terminals.menus.choice.model.hint'),
            'wake' => __('terminals.menus.choice.wake.hint'),
            default => __('terminals.menus.choice.effort.hint'),
        };
    }

    /**
     * The notice's title for a choice of the item that is no longer offered.
     */
    private static function goneTitleOf(string $item): string
    {
        return match ($item) {
            'program' => __('terminals.menus.start.gone.program'),
            'account' => __('terminals.menus.start.gone.account'),
            default => __('terminals.menus.start.gone.model'),
        };
    }

    /**
     * The keys of the start screen.
     *
     * @return list<MenuKeyData>
     */
    private static function startKeys(): array
    {
        return [
            MenuKeyData::from([
                'key' => __('terminals.menus.start.enter'),
                'label' => __('terminals.menus.start.start_key'),
            ]),
            MenuKeyData::from([
                'key' => __('terminals.menus.start.edit_key'),
                'label' => __('terminals.menus.start.edit'),
            ]),
            MenuKeyData::from([
                'key' => __('terminals.menus.start.continue_key'),
                'label' => __('terminals.menus.start.continue'),
            ]),
            MenuKeyData::from([
                'key' => __('terminals.menus.start.settings_key'),
                'label' => __('terminals.menus.start.settings'),
            ]),
            MenuKeyData::from([
                'key' => __('terminals.menus.start.escape'),
                'label' => __('terminals.menus.start.quit'),
            ]),
        ];
    }

    /**
     * The keys of a choice screen.
     *
     * @return list<MenuKeyData>
     */
    private static function choiceKeys(): array
    {
        return [
            MenuKeyData::from([
                'key' => __('terminals.menus.choice.move_keys'),
                'label' => __('terminals.menus.choice.move'),
            ]),
            MenuKeyData::from([
                'key' => __('terminals.menus.start.enter'),
                'label' => __('terminals.menus.choice.choose'),
            ]),
            MenuKeyData::from([
                'key' => __('terminals.menus.start.escape'),
                'label' => __('terminals.menus.choice.back'),
            ]),
        ];
    }
}
