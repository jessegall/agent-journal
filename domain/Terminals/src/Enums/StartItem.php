<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a new chat starts with and is chosen from a list.
 */
enum StartItem: string
{
    use ComparesSelf;

    case Driver = 'driver';
    case Account = 'account';
    case Model = 'model';
    case Effort = 'effort';
    case Wake = 'wake';
    case Skip = 'skip';
    case Folder = 'folder';

    /**
     * Its name on the start screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Driver => __('terminals.menus.start.driver'),
            self::Account => __('terminals.menus.start.account'),
            self::Model => __('terminals.menus.start.model'),
            self::Effort => __('terminals.menus.start.effort'),
            self::Wake => __('terminals.menus.start.wake'),
            self::Skip => __('terminals.menus.start.skip'),
            self::Folder => __('terminals.menus.start.folder'),
        };
    }

    /**
     * What stands above the choices of this item.
     */
    public function listTitle(): string
    {
        return match ($this) {
            self::Driver => __('terminals.menus.choice.driver.title'),
            self::Account => __('terminals.menus.choice.account.title'),
            self::Model => __('terminals.menus.choice.model.title'),
            self::Effort => __('terminals.menus.choice.effort.title'),
            self::Wake => __('terminals.menus.choice.wake.title'),
            self::Skip => __('terminals.menus.choice.skip.title'),
            self::Folder => __('terminals.menus.choice.folder.title'),
        };
    }

    /**
     * The line under its list about what follows from the choice.
     */
    public function listHint(): string
    {
        return match ($this) {
            self::Driver => __('terminals.menus.choice.driver.hint'),
            self::Account => __('terminals.menus.choice.account.hint'),
            self::Model => __('terminals.menus.choice.model.hint'),
            self::Effort => __('terminals.menus.choice.effort.hint'),
            self::Wake => __('terminals.menus.choice.wake.hint'),
            self::Skip => __('terminals.menus.choice.skip.hint'),
            self::Folder => __('terminals.menus.choice.folder.hint'),
        };
    }
}
