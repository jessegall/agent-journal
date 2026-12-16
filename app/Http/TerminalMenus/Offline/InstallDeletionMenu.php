<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\Cancel;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\Next;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Menu;
use Override;

/**
 * A confirmation of the installer before it deletes what stands in the folder chosen, with the choice that keeps it
 * focused first.
 */
abstract class InstallDeletionMenu extends InstallChoiceMenu
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lines(): array
    {
        return [
            '{state.existing_folder}',
            $this->text('deleted'),
        ];
    }

    /**
     * The folder, then the confirmation framed in Danger with Keep it focused first.
     *
     * @return list<MenuSection>
     */
    #[Override]
    protected function sections(): array
    {
        [$folder, $deleted] = $this->lines();
        [$keep, $delete] = $this->choices();

        return [
            Menu::text([$folder]),
            Menu::confirm($this->title(), $deleted, $keep, $delete),
            Menu::keys([new Choose(), new Next(), new Cancel()]),
        ];
    }
}
