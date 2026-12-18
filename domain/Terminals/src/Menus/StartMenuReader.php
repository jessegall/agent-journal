<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Enums\DeliveryMethod;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\ContinueConversation;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\PostChoice;
use App\Http\TerminalMenus\Actions\Quit;
use App\Http\TerminalMenus\Actions\Start;
use App\Http\TerminalMenus\Data\MenuNoticeData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Menu;
use Domain\Projects\Resources\ProjectResource;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Dto\StartSettings;
use Domain\Terminals\Enums\StartNotice;
use Illuminate\Container\Attributes\Config;

/**
 * Reads the start screen of a linked folder's project and the lists its items are chosen from: the programs the providers
 * offer, the owner's accounts for the program, and the program's models and efforts. A choice that is no longer offered
 * is replaced by the first one that is.
 */
final readonly class StartMenuReader
{
    /**
     * Whether the program skips its permission questions: on first, as on is recommended and starts every chat.
     */
    private const array SKIP_CHOICES = [
        'on',
        'off',
    ];

    /**
     * The items of the start screen that are chosen from a list.
     */
    public const array CHOSEN_ITEMS = [
        'program',
        'account',
        'model',
        'effort',
        'wake',
        'skip',
        'folder',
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
    public function startMenuOf(ProjectResource $project, StartSelection $selection): StartMenu
    {
        return new StartMenu($this->settingsOf($project, $selection));
    }

    /**
     * The start screen of the project with the notice of that name on top, such as the chat that was not registered or the
     * choices that changed.
     */
    public function noticedMenuOf(ProjectResource $project, StartSelection $selection, StartNotice $notice): StartMenu
    {
        $shown = $notice->notice();

        $settings = $this->settingsOf($project, $selection)->withNotice($notice->value, $shown);

        return new StartMenu($settings);
    }

    /**
     * Everything the start screen shows for the choices.
     */
    private function settingsOf(ProjectResource $project, StartSelection $selection): StartSettings
    {
        $resolved = $this->resolved($project, $selection);
        $values = $this->valuesOf($project, $resolved);
        $startAddress = route('terminals.menus.choose', [], false);
        $choiceItems = $this->choiceItemsOf($project, $resolved, $startAddress, 'start');
        $tabItems = $this->tabs->startItemsOf($project, $resolved);
        $notices = $this->noticesOf($selection, $resolved);

        return StartSettings::from([
            'journalName' => $this->journalName,
            'projectName' => $project->name,
            'choiceItems' => [
                ...$choiceItems,
                ...$this->skipItemsOf($resolved, $startAddress),
                self::folderItemOf($resolved, $startAddress),
                self::chatsItem(),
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
    public function choiceMenuOf(
        ProjectResource $project,
        StartSelection $selection,
        string $item,
        string $address,
    ): StartChoiceMenu {
        $resolved = $this->resolved($project, $selection);
        $options = $this->markedOptionsOf($project, $resolved, $item);
        $line = "{$this->journalName} · {$project->name}";

        return new StartChoiceMenu(
            $address,
            $item,
            self::headingOf($item),
            $line,
            $options,
            self::hintOf($item),
            self::choiceKeys(),
            $this->valuesOf($project, $resolved),
        );
    }

    /**
     * The choices after the item took the value; what depends on a new program goes back to that program's first options.
     */
    public function chosen(
        ProjectResource $project,
        StartSelection $selection,
        string $item,
        string $value,
    ): StartSelection {
        $changed = $selection->with([$item => $value]);

        return $this->resolved($project, $changed);
    }

    /**
     * Whether the value is one the item offers for these choices.
     */
    public function isOffered(ProjectResource $project, StartSelection $selection, string $item, string $value): bool
    {
        $resolved = $this->resolved($project, $selection);
        $keys = array_column($this->optionsOf($project, $resolved, $item), 'key');

        return in_array($value, $keys, true);
    }

    /**
     * A digest of everything the choices are made from, which changes when a program, an account, a model or an effort
     * is added or goes.
     */
    public function revisionOf(ProjectResource $project, StartSelection $selection): string
    {
        $resolved = $this->resolved($project, $selection);

        $keys = array_map(
            fn (string $item): array => array_column($this->optionsOf($project, $resolved, $item), 'key'),
            self::CHOSEN_ITEMS,
        );

        $listed = json_encode($keys, JSON_THROW_ON_ERROR);

        return hash('sha256', $listed);
    }

    /**
     * The choices with every one that is not offered replaced by the first that is.
     */
    public function resolved(ProjectResource $project, StartSelection $selection): StartSelection
    {
        $provider = $this->providerOf($selection->program);
        $accounts = array_column($this->accountOptionsOf($project, $provider), 'key');
        $models = array_map(static fn (DriverModel $model): string => $model->key(), $provider->models());
        $efforts = array_map(static fn (DriverEffort $effort): string => $effort->key(), $provider->efforts());
        $folder = new Some($selection->folder);

        return StartSelection::builder()
            ->program($provider->key())
            ->account(self::offeredOrFirst($accounts, $selection->account))
            ->model(self::offeredOrFirst($models, $selection->model))
            ->effort(self::offeredOr($efforts, $provider->defaultEffort()->key(), $selection->effort))
            ->wake($this->deliveryMethodOf($project, $provider, $selection))
            ->tabChoices($selection->tabChoices)
            ->canType($selection->canType)
            ->skip(self::skipOf($selection))
            ->name($selection->name)
            ->folder(self::offeredOrFirst(self::folderKeysOf($selection->isGitRepository), $folder))
            ->isGitRepository($selection->isGitRepository)
            ->build();
    }

    /**
     * The provider of the program's key, or the first provider when none was chosen or no provider has it.
     *
     * @param  Option<string>  $program
     * @return AccountProvider
     */
    public function providerOf(Option $program = new None()): AccountProvider
    {
        $offered = $program->filter($this->isOfferedProgram(...));

        return $offered->map($this->providers->of(...))->getOrCall($this->firstProvider(...));
    }

    /**
     * Whether a provider has the program's key.
     */
    private function isOfferedProgram(string $key): bool
    {
        return in_array($key, $this->providers->keys(), true);
    }

    /**
     * The first provider the journal offers.
     */
    private function firstProvider(): AccountProvider
    {
        return $this->providers->all()[0];
    }

    /**
     * The choices the screen sends back with a choice, with the digest of what they were made from.
     *
     * @param  ProjectResource  $project
     * @param  StartSelection  $resolved
     * @return array<string, string>
     */
    public function valuesOf(ProjectResource $project, StartSelection $resolved): array
    {
        $isSkipping = self::skipOf($resolved) === 'on';

        $values = [
            ...$resolved->values(),
            'revision' => $this->revisionOf($project, $resolved),
        ];

        foreach ($this->providerOf($resolved->program)->skipFlagWhen($isSkipping) as $skipFlag) {
            $values['skipFlag'] = $skipFlag;
        }

        return $values;
    }

    /**
     * The item of the terminal settings with the way a waiting message reaches the program.
     */
    public function wakeItemOf(
        ProjectResource $project,
        StartSelection $selection,
        string $address,
        string $screen,
    ): TerminalMenuItemData {
        $deliveryMethod = $this->deliveryMethodFor($project, $selection);

        return TerminalMenuItemData::choosing(
            'wake',
            __('terminals.menus.start.wake'),
            $deliveryMethod->label(),
            new PostChoice($address, $screen, 'wake'),
        );
    }

    /**
     * The items of the start screen with what a new chat starts with.
     *
     * @param  ProjectResource  $project
     * @param  StartSelection  $resolved
     * @param  string  $address  Where a choice made on a row is sent.
     * @param  string  $screen  The name of the screen the rows stand on.
     * @return list<TerminalMenuItemData>
     */
    public function choiceItemsOf(
        ProjectResource $project,
        StartSelection $resolved,
        string $address,
        string $screen,
    ): array {
        $provider = $this->providerOf($resolved->program);
        $accounts = $this->accountOptionsOf($project, $provider);
        $account = $resolved->account->map(self::labelOfKey($accounts, ?));

        return [
            TerminalMenuItemData::choosing(
                'program',
                __('terminals.menus.start.program'),
                $provider->label(),
                new PostChoice($address, $screen, 'program'),
            ),
            ...self::chosenItem('account', __('terminals.menus.start.account'), $address, $screen, $account),
            ...self::chosenItem('model', __('terminals.menus.start.model'), $address, $screen, $resolved->model),
            ...self::chosenItem('effort', __('terminals.menus.start.effort'), $address, $screen, $resolved->effort),
        ];
    }

    /**
     * The item that shows what was chosen and changes it; no item while nothing was.
     *
     * @param  string  $name
     * @param  string  $label
     * @param  string  $address
     * @param  string  $screen
     * @param  Option<string>  $chosen
     * @return list<TerminalMenuItemData>
     */
    private static function chosenItem(
        string $name,
        string $label,
        string $address,
        string $screen,
        Option $chosen = new None(),
    ): array {
        $choice = new PostChoice($address, $screen, $name);

        return [
            ...$chosen->map(TerminalMenuItemData::choosing($name, $label, ?, $choice)),
        ];
    }

    /**
     * The item of the start screen that lists this folder's earlier chats, one of which can go on here.
     */
    private static function chatsItem(): TerminalMenuItemData
    {
        $label = __('terminals.menus.start.chats');
        $line = __('terminals.menus.start.chats_line');

        return TerminalMenuItemData::choosing('chats', $label, $line, new ContinueConversation());
    }

    /**
     * The item of the start screen that says whether the chat works in this folder or in a separate copy of it.
     */
    private static function folderItemOf(StartSelection $resolved, string $address): TerminalMenuItemData
    {
        $choice = new PostChoice($address, 'start', 'folder');
        $label = self::folderLabelOf($resolved->folder);

        return TerminalMenuItemData::choosing('folder', __('terminals.menus.start.folder'), $label, $choice);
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
            return [
                'here',
                'copy',
            ];
        }

        return [
            'here',
        ];
    }

    /**
     * The words for working in this folder or in a separate copy.
     */
    private static function folderLabelOf(string $folder): string
    {
        return match ($folder) {
            'copy' => __('terminals.menus.start.folder_copy'),
            default => __('terminals.menus.start.folder_here'),
        };
    }

    /**
     * The line that says what working in this folder or in a separate copy does.
     */
    private static function folderLineOf(string $folder): string
    {
        return match ($folder) {
            'copy' => __('terminals.menus.start.folder_copy_line'),
            default => __('terminals.menus.start.folder_here_line'),
        };
    }

    /**
     * A folder as an option: its key, its name and what it does.
     */
    private static function folderOption(string $folder): TerminalMenuItemData
    {
        $option = TerminalMenuItemData::withoutAddress($folder, self::folderLabelOf($folder), Icon::Terminal);

        return $option->withLine(self::folderLineOf($folder));
    }

    /**
     * A notice for each choice that was given but is no longer offered; an effort is replaced without one.
     *
     * @param  StartSelection  $selection
     * @param  StartSelection  $resolved
     * @return list<MenuNoticeData>
     */
    private function noticesOf(StartSelection $selection, StartSelection $resolved): array
    {
        $notices = [];

        foreach ([
            'program',
            'account',
            'model',
        ] as $item) {
            $given = Option::fromArraysValue($selection->values(), $item);
            $kept = Option::fromArraysValue($resolved->values(), $item);
            $isGone = $given->isDefined() && ! $given->isSameAs($kept);

            if ($isGone) {
                $title = self::goneTitleOf($item);
                $text = __('terminals.menus.start.gone.choose_again');

                $notices[] = Menu::notice(PageNoticeData::of(Icon::Terminal, $title, $text), MenuRole::Warning);
            }
        }

        return $notices;
    }

    /**
     * What the item is chosen from for these choices.
     *
     * @param  ProjectResource  $project
     * @param  StartSelection  $resolved
     * @param  string  $item
     * @return list<TerminalMenuItemData>
     */
    private function optionsOf(ProjectResource $project, StartSelection $resolved, string $item): array
    {
        $provider = $this->providerOf($resolved->program);

        return match ($item) {
            'program' => array_map(self::programOption(...), $this->providers->all()),
            'account' => array_map(self::accountOption(...), $this->accountOptionsOf($project, $provider)),
            'model' => array_map(self::modelOption(...), $provider->models()),
            'wake' => array_map(
                self::deliveryMethodOption(...),
                self::deliveryMethodsOf($provider, $resolved->canType),
            ),
            'skip' => array_map(self::skipOption(...), self::SKIP_CHOICES),
            'folder' => array_map(self::folderOption(...), self::folderKeysOf($resolved->isGitRepository)),
            default => array_map(self::effortOption(...), $provider->efforts()),
        };
    }

    /**
     * The owner's accounts for the program, the one on the machine first, by their id; the machine's login when the owner
     * has none there yet, and only that one when the program cannot sign in with an account the journal holds.
     *
     * @param  ProjectResource  $project
     * @param  AccountProvider  $provider
     * @return list<array{key: string, label: string}>
     */
    private function accountOptionsOf(ProjectResource $project, AccountProvider $provider): array
    {
        $local = Account::query()->localOf($project->actorId, $provider)->option();

        $machine = $local->map(self::accountOptionOf(...))->getOrElse([
            'key' => self::MACHINE_LOGIN,
            'label' => __('terminals.menus.start.machine_login'),
        ]);

        if (! $provider->terminalDriver()::signsInWithHeldAccounts()) {
            return [
                $machine,
            ];
        }

        $held = Account::query()->heldFor($provider)->newestFirst()->get()->all();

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
     * The way a waiting message reaches the program of the choices: the one chosen when it is offered, else the one the
     * owner's local account keeps, else the program's default.
     */
    public function deliveryMethodFor(ProjectResource $project, StartSelection $selection): DeliveryMethod
    {
        $provider = $this->providerOf($selection->program);
        $deliveryMethod = $this->deliveryMethodOf($project, $provider, $selection);

        return DeliveryMethod::from($deliveryMethod);
    }

    /**
     * The way to reach the program: the one chosen when it is offered, else the one the owner's local account keeps, else
     * the program's default.
     */
    private function deliveryMethodOf(
        ProjectResource $project,
        AccountProvider $provider,
        StartSelection $selection,
    ): string {
        $deliveryMethods = self::deliveryMethodsOf($provider, $selection->canType);
        $offered = array_map(static fn (DeliveryMethod $method): string => $method->value, $deliveryMethods);
        $local = Account::query()->localOf($project->actorId, $provider)->option();
        $keptDeliveryMethod = $local->flatMap(static fn (Account $account): Option => $account->delivery_method);
        $kept = $keptDeliveryMethod->map(static fn (DeliveryMethod $deliveryMethod): string => $deliveryMethod->value);
        $wake = $selection->wake->orElse($kept);

        return self::offeredOrFirst($offered, $wake);
    }

    /**
     * The ways the program can be prompted in this terminal: typing only where the terminal can type.
     *
     * @param  AccountProvider  $provider
     * @param  bool  $canType
     * @return list<DeliveryMethod>
     */
    private static function deliveryMethodsOf(AccountProvider $provider, bool $canType): array
    {
        if ($canType) {
            return $provider->deliveryMethods();
        }

        $methods = array_filter($provider->deliveryMethods(), self::worksWithoutTyping(...));

        return array_values($methods);
    }

    /**
     * Whether the way works in a terminal that cannot type into the program.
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
     * What the item is chosen from, with its current choice marked.
     *
     * @param  ProjectResource  $project
     * @param  StartSelection  $resolved
     * @param  string  $item
     * @return list<TerminalMenuItemData>
     */
    private function markedOptionsOf(ProjectResource $project, StartSelection $resolved, string $item): array
    {
        $current = $resolved->values()[$item];
        $options = $this->optionsOf($project, $resolved, $item);

        return self::markedOptions($options, $current);
    }

    /**
     * Each option marked as the current choice or as one that can be chosen.
     *
     * @param  list<TerminalMenuItemData>  $options
     * @param  string  $current
     * @return list<TerminalMenuItemData>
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
    private static function markedOption(TerminalMenuItemData $option, string $current): TerminalMenuItemData
    {
        $isCurrent = $option->key === $current;

        if ($isCurrent) {
            return $option->withMark('chosen', __('terminals.menus.choice.current'));
        }

        return $option->withMark('option', __('terminals.menus.choice.available'));
    }

    /**
     * A program as an option: its key and its name.
     */
    private static function programOption(AccountProvider $provider): TerminalMenuItemData
    {
        return TerminalMenuItemData::withoutAddress($provider->key(), $provider->label(), Icon::Terminal);
    }

    /**
     * An account as an option: its id and its name.
     *
     * @param  array{key: string, label: string}  $account
     * @return TerminalMenuItemData
     */
    private static function accountOption(array $account): TerminalMenuItemData
    {
        return TerminalMenuItemData::withoutAddress($account['key'], $account['label'], Icon::Terminal);
    }

    /**
     * A model as an option, by its key.
     */
    private static function modelOption(DriverModel $model): TerminalMenuItemData
    {
        return TerminalMenuItemData::withoutAddress($model->key(), $model->key(), Icon::Terminal);
    }

    /**
     * The item that says whether the program requires permission for each tool, for a program that can skip them.
     *
     * @param  StartSelection  $resolved
     * @param  string  $address
     * @return list<TerminalMenuItemData>
     */
    private function skipItemsOf(StartSelection $resolved, string $address): array
    {
        $canSkip = $this->providerOf($resolved->program)->skipPermissionsFlag()->isDefined();

        if (! $canSkip) {
            return [];
        }

        return [
            $this->skipItemOf($resolved, $address),
        ];
    }

    /**
     * The item of the start screen that says whether the program requires permission for each tool.
     */
    private function skipItemOf(StartSelection $resolved, string $address): TerminalMenuItemData
    {
        $choice = new PostChoice($address, 'start', 'skip');
        $label = self::skipLabelOf(self::skipOf($resolved));

        return TerminalMenuItemData::choosing('skip', __('terminals.menus.start.skip'), $label, $choice);
    }

    /**
     * Whether the program skips its permission questions, on or off: the choice when it is offered, else the first.
     */
    private static function skipOf(StartSelection $selection): string
    {
        return self::offeredOrFirst(self::SKIP_CHOICES, $selection->skip);
    }

    /**
     * Whether permission questions are skipped, as an option: on or off, and its words.
     */
    private static function skipOption(string $choice): TerminalMenuItemData
    {
        return TerminalMenuItemData::withoutAddress($choice, self::skipLabelOf($choice), Icon::Terminal);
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

    /**
     * A way to reach the program as an option: its key and its name.
     */
    private static function deliveryMethodOption(DeliveryMethod $deliveryMethod): TerminalMenuItemData
    {
        return TerminalMenuItemData::withoutAddress($deliveryMethod->value, $deliveryMethod->label(), Icon::Terminal);
    }

    /**
     * An effort as an option, by its key.
     */
    private static function effortOption(DriverEffort $effort): TerminalMenuItemData
    {
        return TerminalMenuItemData::withoutAddress($effort->key(), $effort->key(), Icon::Terminal);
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
            'skip' => __('terminals.menus.choice.skip.title'),
            'folder' => __('terminals.menus.choice.folder.title'),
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
            'skip' => __('terminals.menus.choice.skip.hint'),
            'folder' => __('terminals.menus.choice.folder.hint'),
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
     * @return list<MenuAction>
     */
    private static function startKeys(): array
    {
        return [
            new Start(),
            new ContinueConversation(),
            new Quit(),
        ];
    }

    /**
     * The keys of a choice screen.
     *
     * @return list<MenuAction>
     */
    private static function choiceKeys(): array
    {
        return [
            new Move(),
            new Choose(),
            new GoBack(),
        ];
    }
}
