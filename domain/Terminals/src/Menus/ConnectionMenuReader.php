<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\AccountFilters;
use App\Engine\Drivers\Accounts\Contracts\AccountsApi;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\SetupOptionReader;
use Domain\Terminals\Dto\StartSelection;

/**
 * Reads the connection tab of a folder: what the folder is connected to, how each driver signs in, and the ways the
 * enabled domains offer to connect a project.
 */
final readonly class ConnectionMenuReader
{
    public function __construct(
        private StartMenuTabReader $tabs,
        private PresentProviders $providers,
        private SetupOptionReader $options,
        private AccountsApi $accounts,
    ) {}

    /**
     * The connection tab of the folder's project, keeping the start's choices.
     */
    public function connectionMenuOf(ProjectContract $project, StartSelection $selection): ConnectionMenu
    {
        $frame = $this->tabs->frameOf($project, $selection);
        $connectionItems = $this->connectionItemsOf($project);
        $choiceItems = array_map(self::choiceItemOf(...), $this->options->options());

        return new ConnectionMenu($frame, $connectionItems, $choiceItems);
    }

    /**
     * The folder, and each driver the user has with how it signs in; the journal and the project stand under the tab's title.
     *
     * @param  ProjectContract  $project
     * @return list<TerminalMenuItemData>
     */
    private function connectionItemsOf(ProjectContract $project): array
    {
        $folder = TerminalMenuItemData::of(
            'folder',
            __('terminals.menus.connection.folder'),
        );

        $driverItems = array_map(
            $this->driverItemOf(?, $project->actorId),
            $this->providers->forActor($project->actorId),
        );

        foreach ($project->linkedFolder() as $location) {
            $folder = $folder->withLine($location);
        }

        return [$folder, ...$driverItems];
    }

    /**
     * A driver and how it signs in: with an account the journal holds, or as it is signed in on the machine.
     */
    private function driverItemOf(AccountProvider $provider, string $actorId): TerminalMenuItemData
    {
        $isHeld = $this->accounts->exists(AccountFilters::offeredTo($provider, $actorId));

        $driverItem = TerminalMenuItemData::of(
            "driver-{$provider->key()}",
            $provider->label(),
        );

        if ($isHeld) {
            return $driverItem->withLine(__('terminals.menus.connection.signed_in'));
        }

        return $driverItem->withLine(__('terminals.menus.connection.machine_sign_in'));
    }

    /**
     * A way to connect a project as an item that opens its page.
     */
    private static function choiceItemOf(SetupOptionData $option): TerminalMenuItemData
    {
        $address = url($option->href->get());
        $page = MenuAction::openPage($address);

        return TerminalMenuItemData::of("connect-{$option->choice}", $option->title)->onSelect($page);
    }
}
