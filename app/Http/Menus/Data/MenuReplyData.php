<?php

declare(strict_types=1);

namespace App\Http\Menus\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Menus\Enums\MenuReplyStatus;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The answer to one opening of a menu: which opening it answers, the menu's key and subject, and the menu when it is ready.
 */
#[TypeScript]
final class MenuReplyData extends JournalData
{
    /**
     * @param  string  $opening
     * @param  string  $key
     * @param  string  $subject
     * @param  MenuReplyStatus  $status
     * @param  Option<MenuData>  $menu
     */
    public function __construct(
        public readonly string $opening,
        public readonly string $key,
        public readonly string $subject,
        public readonly MenuReplyStatus $status,
        public readonly Option $menu = new None(),
    ) {}

    /**
     * The menu, ready to show.
     */
    public static function ready(string $opening, string $key, string $subject, MenuData $menu): self
    {
        return new self($opening, $key, $subject, MenuReplyStatus::Ready, new Some($menu));
    }

    /**
     * The reply with the page's menu behind one item, below the menu's own and above its delete, which stays last; a
     * menu that cannot be shown stays so.
     */
    public function withPageMenu(MenuData $page): self
    {
        $menu = $this->menu->map(static fn (MenuData $own): MenuData => $own->withPageMenu($page));

        return clone ($this, ['menu' => $menu]);
    }

    /**
     * A menu that cannot be shown.
     */
    public static function unavailable(string $opening, string $key, string $subject): self
    {
        return new self($opening, $key, $subject, MenuReplyStatus::Unavailable);
    }
}
