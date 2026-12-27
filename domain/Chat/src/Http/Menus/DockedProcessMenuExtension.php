<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Shell\Models\Process;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Override;

/**
 * Adds Copy command and Stop to the menu of a docked command.
 */
#[ExtendsMenu(DockCardMenu::KEY)]
final readonly class DockedProcessMenuExtension implements MenuExtension
{
    public function __construct(private DockMenuReader $cards) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        foreach ($this->cards->cardOf($request) as [, $record]) {
            if ($record instanceof Process) {
                return $menu
                    ->withGroup(ProcessMenuExtension::copyGroupOf($record))
                    ->withGroup(ProcessMenuExtension::stopGroupOf($record));
            }
        }

        return $menu;
    }
}
