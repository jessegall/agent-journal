<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The earlier conversations of a folder's owner in its project, newest first, each with when it was last used or that it
 * is open in another terminal.
 */
final class TerminalChatsMenu extends TerminalMenu
{
    /**
     * The address the screen is read from again.
     */
    public const string ADDRESS = '/terminal/menus/v1/chats';

    /**
     * @param  string  $line
     * @param  list<ListPageItemData>  $items
     */
    public function __construct(
        public readonly string $line,
        public readonly array $items,
    ) {}

    #[Override]
    public static function key(): string
    {
        return 'chats';
    }

    #[Override]
    protected function title(): string
    {
        return __('terminals.menus.chats.title');
    }

    #[Override]
    protected function refreshAddress(): Option
    {
        return new Some(self::ADDRESS);
    }

    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), $this->line),
            Menu::pagedList('chats', $this->items),
            Menu::text([__('terminals.menus.chats.yours')]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('terminals.menus.choice.move_keys'),
                    'label' => __('terminals.menus.choice.move'),
                ]),
                MenuKeyData::from([
                    'key' => __('terminals.menus.start.enter'),
                    'label' => __('terminals.menus.chats.continue'),
                ]),
                MenuKeyData::from([
                    'key' => __('terminals.menus.start.escape'),
                    'label' => __('terminals.menus.choice.back'),
                ]),
            ]),
        ];
    }
}
