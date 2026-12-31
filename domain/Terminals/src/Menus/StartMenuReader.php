<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\InstallationName;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuNoticeData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Enums\MenuItemMark;
use App\Http\TerminalMenus\Enums\MenuRole;
use App\Http\TerminalMenus\Keys\MenuKey;
use App\Http\TerminalMenus\Menu;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Dto\StartSelection;
use Domain\Terminals\Dto\StartSettings;
use Domain\Terminals\Enums\StartItem;
use Domain\Terminals\Enums\StartNotice;
use Domain\Terminals\Support\LocalAgentAccountChooser;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the start screen of a linked folder's project and the lists its items are chosen from: the drivers the providers
 * offer, the owner's accounts for the driver, and the driver's models and efforts. A choice that is no longer offered
 * is replaced by the first one that is.
 */
#[Scoped]
final readonly class StartMenuReader
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private StartMenuTabReader $tabs,
        private InstallationName $journalName,
        private AccountsApi $accounts,
        private PresentProviders $present,
        private Settings $settings,
        private LocalAgentAccountChooser $heldAccounts,
    ) {}

    /**
     * What a chat of the project can start with and what is chosen of it, as it stands now.
     */
    public function optionsFor(ProjectContract $project, StartSelection $selection): StartOptions
    {
        $present = $this->present->forActor($project->actorId);
        $all = $this->providers->all();
        $usable = $present === [] ? $all : $present;
        $providers = self::offeredOf($usable, $all, $selection->installedDrivers());
        $provider = $this->providerOf($providers, $selection->driver);
        $held = $this->heldAccounts->heldSigningIn($project->actorId, $provider);
        $local = $this->accounts->findFirst(AccountFilters::localOf($project->actorId, $provider));

        return new StartOptions(
            $providers,
            $provider,
            $selection,
            $held,
            $this->settings,
            $local,
        );
    }

    /**
     * The start screen of the project with the choices, each replaced by the first offered one when it is not offered.
     */
    public function startMenuOf(ProjectContract $project, StartOptions $options): StartMenu
    {
        return new StartMenu($this->settingsOf($project, $options));
    }

    /**
     * The start screen of the project with the notice of that name on top, such as the chat that was not registered or the
     * choices that changed.
     */
    public function noticedMenuOf(ProjectContract $project, StartOptions $options, StartNotice $notice): StartMenu
    {
        $shown = $notice->notice();

        $settings = $this->settingsOf($project, $options)->withNotice($notice->value, $shown);

        return new StartMenu($settings);
    }

    /**
     * Everything the start screen shows for the choices.
     */
    private function settingsOf(ProjectContract $project, StartOptions $options): StartSettings
    {
        $startAddress = route('terminals.menus.choose', [], false);
        $choiceItems = $this->choiceItemsOf($options, $options->chosen, $startAddress, 'start');
        $tabItems = $this->tabs->startItemsOf($project, $options->chosen);

        return new StartSettings(
            journalName: $this->journalName->value(),
            projectName: $project->name,
            choiceItems: [
                ...$choiceItems,
                ...self::skipItemsOf($options, $startAddress),
                self::folderItemOf($options, $startAddress),
                self::chatsItem(),
                ...self::resumeItemsOf($options),
                ...$tabItems,
            ],
            keys: self::startKeysOf($options),
            notices: self::noticesOf($options),
            values: $options->values(),
            refreshValues: $options->given->values(),
        );
    }

    /**
     * The list an item of the start screen is chosen from, with the current choice marked.
     */
    public function choiceMenuOf(
        ProjectContract $project,
        StartOptions $options,
        StartItem $item,
        string $address,
    ): StartChoiceMenu {
        $line = "{$this->journalName->value()} · {$project->name}";
        $offered = self::markedOptions($options->optionsOf($item), $options->chosen->values()[$item->value]);

        return new StartChoiceMenu(
            $address,
            $item->value,
            $item->listTitle(),
            $line,
            $offered,
            $item->listHint(),
            self::choiceKeys(),
            $options->values(),
        );
    }

    /**
     * The provider of the driver's key among those offered, or the first of them when none of them has it.
     *
     * @param  list<AccountProvider>  $offered
     * @param  Option<string>  $driver
     * @return AccountProvider
     */
    private function providerOf(array $offered, Option $driver = new None()): AccountProvider
    {
        foreach ($driver as $key) {
            $chosen = array_find($offered, static fn (AccountProvider $provider): bool => $provider->key() === $key);

            return $chosen ?? $offered[0];
        }

        return $offered[0];
    }

    /**
     * The item of the terminal settings with the way a waiting message reaches the driver.
     */
    public function wakeItemOf(
        StartOptions $options,
        string $address,
        string $screen,
    ): TerminalMenuItemData {
        return TerminalMenuItemData::choosing(
            StartItem::Wake->value,
            StartItem::Wake->label(),
            $options->deliveryMethod()->label(),
            MenuAction::postChoice($address, $screen, StartItem::Wake->value),
        );
    }

    /**
     * The items of the start screen with what a new chat starts with.
     *
     * @param  StartOptions  $options
     * @param  StartSelection  $shown  The choices the rows show.
     * @param  string  $address  Where a choice made on a row is sent.
     * @param  string  $screen  The name of the screen the rows stand on.
     * @return list<TerminalMenuItemData>
     */
    public function choiceItemsOf(
        StartOptions $options,
        StartSelection $shown,
        string $address,
        string $screen,
    ): array {
        $account = $shown->account->flatMap($options->findAccountLabel(...));

        return [
            ...self::driverItemOf($options, $address, $screen),
            ...self::chosenItem(StartItem::Account, $address, $screen, $account),
            ...self::chosenItem(StartItem::Model, $address, $screen, $shown->model),
            ...self::chosenItem(StartItem::Effort, $address, $screen, $shown->effort),
        ];
    }

    /**
     * The item with the driver a new chat starts with; none when there is no other to choose.
     *
     * @param  StartOptions  $options
     * @param  string  $address
     * @param  string  $screen
     * @return list<TerminalMenuItemData>
     */
    private static function driverItemOf(StartOptions $options, string $address, string $screen): array
    {
        if (! $options->offersDriverChoice()) {
            return [];
        }

        return [
            TerminalMenuItemData::choosing(
                StartItem::Driver->value,
                StartItem::Driver->label(),
                $options->provider->label(),
                MenuAction::postChoice($address, $screen, StartItem::Driver->value),
            ),
        ];
    }

    /**
     * The usable providers whose program the machine has; without one any it has, and without those all that are usable.
     *
     * @param  list<AccountProvider>  $usable
     * @param  list<AccountProvider>  $all
     * @param  list<string>  $installed
     * @return list<AccountProvider>
     */
    private static function offeredOf(array $usable, array $all, array $installed): array
    {
        foreach ([$usable, $all] as $providers) {
            $present = self::installedOf($providers, $installed);

            if ($present !== []) {
                return $present;
            }
        }

        return $usable;
    }

    /**
     * The providers whose program the machine has.
     *
     * @param  list<AccountProvider>  $providers
     * @param  list<string>  $installed
     * @return list<AccountProvider>
     */
    private static function installedOf(array $providers, array $installed): array
    {
        return array_values(array_filter(
            $providers,
            static fn (AccountProvider $provider): bool => in_array($provider->key(), $installed, true),
        ));
    }

    /**
     * The item that shows what was chosen and changes it; no item while nothing was.
     *
     * @param  StartItem  $item
     * @param  string  $address
     * @param  string  $screen
     * @param  Option<string>  $chosen
     * @return list<TerminalMenuItemData>
     */
    private static function chosenItem(
        StartItem $item,
        string $address,
        string $screen,
        Option $chosen = new None(),
    ): array {
        $choice = MenuAction::postChoice($address, $screen, $item->value);

        return [...$chosen->map(TerminalMenuItemData::choosing($item->value, $item->label(), ?, $choice))];
    }

    /**
     * The item of the start screen that lists the chats of the project, one of which can go on here.
     */
    private static function chatsItem(): TerminalMenuItemData
    {
        $label = __('terminals.menus.start.chats');
        $line = __('terminals.menus.start.chats_line');

        return TerminalMenuItemData::choosing('chats', $label, $line, self::continueConversation());
    }

    /**
     * The item of the start screen that lists the chosen driver's earlier sessions of this folder, one of which a new chat
     * carries on; none for a driver that cannot.
     *
     * @param  StartOptions  $options
     * @return list<TerminalMenuItemData>
     */
    private static function resumeItemsOf(StartOptions $options): array
    {
        if (! $options->resumesSessions()) {
            return [];
        }

        $label = __('terminals.menus.start.resume');
        $line = __('terminals.menus.start.resume_line');

        return [TerminalMenuItemData::choosing('resume', $label, $line, self::resumeSession())];
    }

    /**
     * The item of the start screen that says whether the chat works in this folder or in a separate copy of it.
     */
    private static function folderItemOf(StartOptions $options, string $address): TerminalMenuItemData
    {
        return TerminalMenuItemData::choosing(
            StartItem::Folder->value,
            StartItem::Folder->label(),
            $options->folderLabel(),
            MenuAction::postChoice($address, 'start', StartItem::Folder->value),
        );
    }

    /**
     * A notice for each choice that was given but is no longer offered; an effort is replaced without one.
     *
     * @param  StartOptions  $options
     * @return list<MenuNoticeData>
     */
    private static function noticesOf(StartOptions $options): array
    {
        $notices = [];

        foreach ($options->goneItems() as $item) {
            $title = self::goneTitleOf($item);
            $text = __('terminals.menus.start.gone.choose_again');

            $notices[] = Menu::notice(PageNoticeData::of(Icon::Terminal, $title, $text), MenuRole::Warning);
        }

        return $notices;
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
            return $option->withMark(MenuItemMark::Chosen, __('terminals.menus.choice.current'));
        }

        return $option->withMark(MenuItemMark::Option, __('terminals.menus.choice.available'));
    }

    /**
     * The item that says whether the driver requires permission for each tool, for a driver that can skip them.
     *
     * @param  StartOptions  $options
     * @param  string  $address
     * @return list<TerminalMenuItemData>
     */
    private static function skipItemsOf(StartOptions $options, string $address): array
    {
        if (! $options->canSkipPermissions()) {
            return [];
        }

        return [self::skipItemOf($options, $address)];
    }

    /**
     * The item of the start screen that says whether the driver requires permission for each tool.
     */
    private static function skipItemOf(StartOptions $options, string $address): TerminalMenuItemData
    {
        $item = StartItem::Skip;
        $choice = MenuAction::postChoice($address, 'start', $item->value);

        return TerminalMenuItemData::choosing($item->value, $item->label(), $options->skipLabel(), $choice);
    }

    /**
     * The notice's title for a choice of the item that is no longer offered.
     */
    private static function goneTitleOf(StartItem $item): string
    {
        return match ($item) {
            StartItem::Driver => __('terminals.menus.start.gone.driver'),
            StartItem::Account => __('terminals.menus.start.gone.account'),
            default => __('terminals.menus.start.gone.model'),
        };
    }

    /**
     * The keys of the start screen: start, the chats, the sessions only for a driver that resumes them, and quit.
     *
     * @param  StartOptions  $options
     * @return list<MenuAction>
     */
    private static function startKeysOf(StartOptions $options): array
    {
        if (! $options->resumesSessions()) {
            return [MenuAction::start(), self::continueConversation(), MenuAction::quit()];
        }

        return [MenuAction::start(), self::continueConversation(), self::resumeSession(), MenuAction::quit()];
    }

    /**
     * The keys of a choice screen.
     *
     * @return list<MenuAction>
     */
    private static function choiceKeys(): array
    {
        return [MenuAction::move(), MenuAction::choose(), MenuAction::goBack()];
    }

    /**
     * The action that lists the chats of the project, with C as its key.
     */
    private static function continueConversation(): MenuAction
    {
        return MenuAction::named(
            'continue_conversation',
            __('terminals.menus.actions.continue_conversation'),
            MenuKey::letter('c'),
        );
    }

    /**
     * The action that lists the chosen driver's earlier sessions of this folder, with S as its key.
     */
    private static function resumeSession(): MenuAction
    {
        return MenuAction::named('resume_session', __('terminals.menus.actions.resume_session'), MenuKey::letter('s'));
    }
}
