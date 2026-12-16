<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Str;
use Override;
use PhpOption\Option;

/**
 * The menu of one item a chat shows, marked by its chat and its own key; none for an item of a chat the viewer is not
 * shown.
 *
 * @template TItem of object
 */
abstract readonly class ChatItemMenu implements ContextMenu, LazyMenu
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The item the key names among those of the chat's runs, by the chat's subject.
     *
     * @param  string  $chatSubject
     * @param  string  $itemKey
     * @return Option<TItem>
     */
    abstract protected function itemOf(string $chatSubject, string $itemKey): Option;

    /**
     * The menu of the item, for the subject the menu was opened on.
     *
     * @param  string  $subject
     * @param  TItem  $item
     * @return MenuData
     */
    abstract protected function menuOf(string $subject, object $item): MenuData;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        $inboxId = Str::before($request->subject, ':');
        $itemKey = Str::after($request->subject, ':');
        $chatSubject = $this->inboxes->shownInboxOf($request->actor, $inboxId)->map(
            static fn (Inbox $shown): string => InboxSubject::of($shown->id),
        );

        return $chatSubject->flatMap(fn (string $shownSubject): Option => $this->itemOf($shownSubject, $itemKey))
            ->map(fn (object $item): MenuData => $this->menuOf($request->subject, $item));
    }

    /**
     * The mark of the menu of an item in the chat.
     */
    public static function markOf(string $inboxId, string $itemKey): string
    {
        return static::key().'/'.$inboxId.':'.$itemKey;
    }
}
