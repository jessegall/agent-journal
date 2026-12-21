<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
use Domain\Terminals\Enums\StartNotice;
use Illuminate\Container\Attributes\Config;

/**
 * Reads the start screen of a linked folder's project and the lists its items are chosen from: the drivers the providers
 * offer, the owner's accounts for the driver, and the driver's models and efforts. A choice that is no longer offered
 * is replaced by the first one that is.
 */
final readonly class StartMenuReader
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private StartMenuTabReader $tabs,
        #[Config('app.name')]
        private string $journalName,
    ) {}

    /**
     * What a chat of the project can start with and what is chosen of it, as it stands now.
     */
    public function optionsFor(ProjectContract $project, StartSelection $selection): StartOptions
    {
        $provider = $this->providerOf($selection->driver);
        $held = Account::query()->heldFor($provider)->allowedFor($project->actorId)->newestFirst()->get()->all();
        $local = Account::query()->localOf($project->actorId, $provider)->option();

        return new StartOptions($this->providers->all(), $provider, $selection, $held, $local);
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
            journalName: $this->journalName,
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
        string $item,
        string $address,
    ): StartChoiceMenu {
        $line = "{$this->journalName} · {$project->name}";
        $offered = self::markedOptions($options->optionsOf($item), $options->chosen->values()[$item]);

        return new StartChoiceMenu(
            $address,
            $item,
            self::headingOf($item),
            $line,
            $offered,
            self::hintOf($item),
            self::choiceKeys(),
            $options->values(),
        );
    }

    /**
     * The provider of the driver's key, or the first provider when none was chosen or no provider has it.
     *
     * @param  Option<string>  $driver
     * @return AccountProvider
     */
    public function providerOf(Option $driver = new None()): AccountProvider
    {
        $offered = $driver->filter($this->isOfferedDriver(...));

        return $offered->map($this->providers->of(...))->getOrCall($this->firstProvider(...));
    }

    /**
     * Whether a provider has the driver's key.
     */
    private function isOfferedDriver(string $key): bool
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
     * The item of the terminal settings with the way a waiting message reaches the driver.
     */
    public function wakeItemOf(
        StartOptions $options,
        string $address,
        string $screen,
    ): TerminalMenuItemData {
        return TerminalMenuItemData::choosing(
            'wake',
            __('terminals.menus.start.wake'),
            $options->deliveryMethod()->label(),
            MenuAction::postChoice($address, $screen, 'wake'),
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
        $account = $shown->account->map($options->accountLabel(...));

        return [
            TerminalMenuItemData::choosing(
                'driver',
                __('terminals.menus.start.driver'),
                $options->provider->label(),
                MenuAction::postChoice($address, $screen, 'driver'),
            ),
            ...self::chosenItem('account', __('terminals.menus.start.account'), $address, $screen, $account),
            ...self::chosenItem('model', __('terminals.menus.start.model'), $address, $screen, $shown->model),
            ...self::chosenItem('effort', __('terminals.menus.start.effort'), $address, $screen, $shown->effort),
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
        $choice = MenuAction::postChoice($address, $screen, $name);

        return [...$chosen->map(TerminalMenuItemData::choosing($name, $label, ?, $choice))];
    }

    /**
     * The item of the start screen that lists this folder's earlier chats, one of which can go on here.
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
            'folder',
            __('terminals.menus.start.folder'),
            $options->folderLabel(),
            MenuAction::postChoice($address, 'start', 'folder'),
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
        $choice = MenuAction::postChoice($address, 'start', 'skip');

        return TerminalMenuItemData::choosing('skip', __('terminals.menus.start.skip'), $options->skipLabel(), $choice);
    }

    /**
     * The title of an item's list.
     */
    private static function headingOf(string $item): string
    {
        return match ($item) {
            'driver' => __('terminals.menus.choice.driver.title'),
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
            'driver' => __('terminals.menus.choice.driver.hint'),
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
            'driver' => __('terminals.menus.start.gone.driver'),
            'account' => __('terminals.menus.start.gone.account'),
            default => __('terminals.menus.start.gone.model'),
        };
    }

    /**
     * The keys of the start screen, with the one of the sessions only for a driver that resumes them.
     *
     * @param  StartOptions  $options
     * @return list<MenuAction>
     */
    private static function startKeysOf(StartOptions $options): array
    {
        if (! $options->resumesSessions()) {
            return [MenuAction::start(), MenuAction::quit()];
        }

        return [MenuAction::start(), self::resumeSession(), MenuAction::quit()];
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
     * Goes on with an earlier conversation.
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
