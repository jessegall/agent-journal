<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dtos\StartSettings;
use Illuminate\Container\Attributes\Config;

/**
 * Reads the start screen of a linked folder's project: what a new chat there starts with, from the providers and the
 * owner's account on the machine.
 */
final readonly class StartMenuReader
{
    public function __construct(
        private AccountProviderRegistry $providers,
        #[Config('app.name')]
        private string $journalName,
    ) {}

    /**
     * The start screen of the project.
     */
    public function startMenuOf(Project $project): StartMenu
    {
        $provider = $this->providers->all()[0];
        $choiceItems = $this->choiceItemsOf($project, $provider);

        $settings = StartSettings::from([
            'journalName' => $this->journalName,
            'projectName' => $project->name,
            'choiceItems' => $choiceItems,
            'keys' => self::keys(),
        ]);

        return new StartMenu($settings);
    }

    /**
     * What a new chat starts with: the program, the account, the model, the effort and the folder.
     *
     * @param  Project  $project
     * @param  AccountProvider  $provider
     * @return list<ListPageItemData>
     */
    private function choiceItemsOf(Project $project, AccountProvider $provider): array
    {
        $account = self::accountLabelOf($project, $provider);

        return [
            ListPageItemData::of('program', __('terminals.menus.start.program'), Icon::Terminal, '')->withLine($provider->label()),
            ListPageItemData::of('account', __('terminals.menus.start.account'), Icon::Terminal, '')->withLine($account),
            ListPageItemData::of('model', __('terminals.menus.start.model'), Icon::Terminal, '')->withLine($provider->cheapestModel()->key()),
            ListPageItemData::of('effort', __('terminals.menus.start.effort'), Icon::Terminal, '')->withLine($provider->lowestEffort()->key()),
            ListPageItemData::of('folder', __('terminals.menus.start.folder'), Icon::Terminal, '')->withLine(__('terminals.menus.start.this_folder')),
        ];
    }

    /**
     * The owner's account for the program on this machine, or the words for the login the program has there.
     */
    private static function accountLabelOf(Project $project, AccountProvider $provider): string
    {
        $account = Account::query()->localOf($project->actor_id, $provider)->option();

        return $account->map(self::labelOf(...))->getOrElse(__('terminals.menus.start.machine_login'));
    }

    /**
     * The name the account is shown by.
     */
    private static function labelOf(Account $account): string
    {
        return $account->label;
    }

    /**
     * The keys of the start screen.
     *
     * @return list<MenuKeyData>
     */
    private static function keys(): array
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
}
