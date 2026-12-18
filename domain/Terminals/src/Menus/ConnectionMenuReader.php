<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Enums\Icon;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Support\SetupOptionReader;
use App\Http\TerminalMenus\Actions\OpenPage;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Resources\ProjectResource;
use Domain\Terminals\Dto\StartSelection;

/**
 * Reads the connection tab of a folder: what the folder is connected to, how each program signs in, and the ways the
 * enabled domains offer to connect a project.
 */
final readonly class ConnectionMenuReader
{
    public function __construct(
        private StartMenuTabReader $tabs,
        private AccountProviderRegistry $providers,
        private SetupOptionReader $options,
        private ProjectsApi $projects,
    ) {}

    /**
     * The connection tab of the folder's project, keeping the start's choices.
     */
    public function connectionMenuOf(ProjectResource $project, StartSelection $selection): ConnectionMenu
    {
        $frame = $this->tabs->frameOf($project, $selection);
        $connectionItems = $this->connectionItemsOf($project);
        $choiceItems = array_map(self::choiceItemOf(...), $this->options->options());

        return new ConnectionMenu($frame, $connectionItems, $choiceItems);
    }

    /**
     * The folder, and each program with how it signs in; the journal and the project stand under the tab's title.
     *
     * @param  ProjectResource  $project
     * @return list<TerminalMenuItemData>
     */
    private function connectionItemsOf(ProjectResource $project): array
    {
        $folder = TerminalMenuItemData::withoutAddress(
            'folder',
            __('terminals.menus.connection.folder'),
            Icon::Terminal,
        );

        $programItems = array_map(self::programItemOf(...), $this->providers->all());

        foreach ($this->projects->connectionOf($project->id)->folder as $location) {
            $folder = $folder->withLine($location);
        }

        return [
            $folder,
            ...$programItems,
        ];
    }

    /**
     * A program and how it signs in: with an account the journal holds, or as it is signed in on the machine.
     */
    private static function programItemOf(AccountProvider $provider): TerminalMenuItemData
    {
        $isHeld = Account::query()->heldFor($provider)->exists();

        $programItem = TerminalMenuItemData::withoutAddress(
            "program-{$provider->key()}",
            $provider->label(),
            Icon::Terminal,
        );

        if ($isHeld) {
            return $programItem->withLine(__('terminals.menus.connection.signed_in'));
        }

        return $programItem->withLine(__('terminals.menus.connection.machine_sign_in'));
    }

    /**
     * A way to connect a project as an item that opens its page.
     */
    private static function choiceItemOf(SetupOptionData $option): TerminalMenuItemData
    {
        $address = url((string) $option->href);
        $page = new OpenPage($address);

        return TerminalMenuItemData::withoutAddress(
            "connect-{$option->choice}",
            $option->title,
            $option->icon,
        )->onSelect($page);
    }
}
