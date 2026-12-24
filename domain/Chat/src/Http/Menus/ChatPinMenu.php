<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Menus\Actions\CopyTextMenuActionData;
use App\Http\Menus\Attributes\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Data\ChatPinData;
use Domain\Chat\Http\Menus\Actions\OpenPinMenuActionData;
use Domain\Chat\Models\ChatPin;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\ChatPinReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Override;

/**
 * The menu of a pin at the top of a chat: all its words, then Open, Copy link for a web address, and Close; none for a
 * pin that is closed or opens nothing any more.
 */
#[ContextMenu(self::KEY)]
final readonly class ChatPinMenu implements LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'chat.pin';

    public function __construct(
        private ChatPinReader $pins,
        private InboxesApi $inboxes,
        private ChatPolicy $policy,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return ChatPin::findById($request->subject)
            ->filter($this->isOpenToViewer(...))
            ->flatMap($this->menuWhileShown(...));
    }

    /**
     * The menu of the pin; none when what it opens is gone.
     *
     * @param  ChatPin  $pin
     * @return Option<MenuData>
     */
    private function menuWhileShown(ChatPin $pin): Option
    {
        return $this->pins->itemOf($pin)->map(self::menuOf($pin, ?));
    }

    /**
     * Whether the viewer may read the chat of the pin.
     */
    private function isOpenToViewer(ChatPin $pin): bool
    {
        return $this->policy->view($pin->inbox_id);
    }

    /**
     * The menu of the pin as the chat shows it.
     */
    private static function menuOf(ChatPin $pin, ChatPinData $shown): MenuData
    {
        $isWebAddress = $pin->opened()->isWebAddress();
        $copy = Option::when($isWebAddress, static fn (): MenuItemData => self::copyOf($pin));
        $close = $shown->close->map(MenuItemData::fromPageActionData(...));
        $items = [self::openItem(), ...$copy, ...$close];
        $source = "{$shown->source} · {$shown->authorName}";

        return MenuData::forSubject(self::KEY, $pin->id, [MenuGroupData::items('pin', $items)])
            ->withHeading($shown->text, $source)
            ->withTime($pin->pinned_at);
    }

    /**
     * The item that opens the pin as a press on it does.
     */
    private static function openItem(): MenuItemData
    {
        $action = OpenPinMenuActionData::from();

        return MenuItemData::action('open', __('core.frontend.words.open'), $action, Icon::OpenOutside);
    }

    /**
     * The item that copies the web address of the pin.
     */
    private static function copyOf(ChatPin $pin): MenuItemData
    {
        $action = CopyTextMenuActionData::from(['text' => $pin->destination]);

        return MenuItemData::action('copy', __('chat.pin.copy_link'), $action, Icon::Copy);
    }
}
