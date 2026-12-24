<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Support\Str;
use Override;

/**
 * The menu of one item a chat shows, marked by its chat and its own key; none for an item or a chat that is gone,
 * or for a chat the viewer may not see.
 *
 * @template TItem of object
 */
abstract readonly class ChatItemMenu implements LazyMenu
{
    public function __construct(private ChatPolicy $policy) {}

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

        if (! $this->policy->isVisibleTo($request->actor, $inboxId)) {
            return None::create();
        }

        return $this->itemOf(InboxSubject::of($inboxId), $itemKey)->map($this->menuOf($request->subject, ?));
    }

    /**
     * The menu of an item in the chat.
     */
    public static function referenceTo(string $inboxId, string $itemKey): MenuReferenceData
    {
        return MenuReferenceData::to(static::class, "{$inboxId}:{$itemKey}");
    }
}
