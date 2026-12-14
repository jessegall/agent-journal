<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Setups\Data\SetupOptionData;
use App\Http\Support\SetupOptionReader;
use Domain\Projects\Models\Project;
use Domain\Terminals\Dtos\StartSelection;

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
    ) {}

    /**
     * The connection tab of the folder's project, keeping the start's choices.
     */
    public function connectionMenuOf(Project $project, StartSelection $selection): ConnectionMenu
    {
        $frame = $this->tabs->frameOf($project, $selection);
        $connectionItems = $this->connectionItemsOf($project);
        $choiceItems = array_map(self::choiceItemOf(...), $this->options->options());

        return new ConnectionMenu($frame, $connectionItems, $choiceItems);
    }

    /**
     * The folder, and each program with how it signs in; the journal and the project stand under the tab's title.
     *
     * @param  Project  $project
     * @return list<ListPageItemData>
     */
    private function connectionItemsOf(Project $project): array
    {
        $folder = $project->linkedFolder()->getOrElse('');
        $programItems = array_map(self::programItemOf(...), $this->providers->all());

        return [
            ListPageItemData::of('folder', __('terminals.menus.connection.folder'), Icon::Terminal, '')->withLine($folder),
            ...$programItems,
        ];
    }

    /**
     * A program and how it signs in: with an account the journal holds, or as it is signed in on the machine.
     */
    private static function programItemOf(AccountProvider $provider): ListPageItemData
    {
        $isHeld = Account::query()->heldFor($provider)->exists();
        $programItem = ListPageItemData::of("program-{$provider->key()}", $provider->label(), Icon::Terminal, '');

        if ($isHeld) {
            return $programItem->withLine(__('terminals.menus.connection.signed_in'));
        }

        return $programItem->withLine(__('terminals.menus.connection.machine_sign_in'));
    }

    /**
     * A way to connect a project as an item that opens its page.
     */
    private static function choiceItemOf(SetupOptionData $option): ListPageItemData
    {
        return ListPageItemData::of("connect-{$option->choice}", $option->title, $option->icon, (string) $option->href);
    }
}
