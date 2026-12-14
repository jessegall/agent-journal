<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Dtos\StartSettings;
use Domain\Terminals\Http\Requests\TerminalRequest;
use Domain\Terminals\Menus\StartMenu;
use Illuminate\Container\Attributes\Config;

/**
 * The first screen a connected folder's journal command shows, as the terminal draws it.
 */
final readonly class ShowStartMenuController
{
    public function __construct(
        private AccountProviderRegistry $providers,
        #[Config('app.name')]
        private string $journalName,
    ) {}

    /**
     * Answers the start screen of the folder's project.
     */
    public function __invoke(TerminalRequest $request): MenuResponseData
    {
        $project = $request->project();
        $provider = $this->providers->all()[0];

        $settings = StartSettings::from([
            'journalName' => $this->journalName,
            'projectName' => $project->name,
            'choiceItems' => self::choiceItemsOf($provider),
            'keys' => self::keys(),
        ]);

        return new StartMenu($settings)->toMenuResponse();
    }

    /**
     * What a new chat starts with: the program, its model and its effort.
     *
     * @param  AccountProvider  $provider
     * @return list<ListPageItemData>
     */
    private static function choiceItemsOf(AccountProvider $provider): array
    {
        return [
            ListPageItemData::of('program', __('terminals.menus.start.program'), Icon::Terminal, '')->withLine($provider->label()),
            ListPageItemData::of('model', __('terminals.menus.start.model'), Icon::Terminal, '')->withLine($provider->cheapestModel()->key()),
            ListPageItemData::of('effort', __('terminals.menus.start.effort'), Icon::Terminal, '')->withLine($provider->lowestEffort()->key()),
        ];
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
            MenuKeyData::from(['key' => 'Esc', 'label' => __('terminals.menus.start.quit')]),
        ];
    }
}
