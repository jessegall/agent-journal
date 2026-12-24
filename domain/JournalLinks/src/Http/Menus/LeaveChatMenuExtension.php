<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Policies\JournalLinkPolicy;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Override;

/**
 * Lets the user a shared chat is for leave it from its menu, which ends it for both journals.
 */
#[ExtendsMenu(ChatMenu::KEY)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class LeaveChatMenuExtension implements MenuExtension
{
    public function __construct(private LinkedJournalsCache $links, private JournalLinkPolicy $policy) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        if (! $this->links->isAnyLinked()) {
            return $menu;
        }

        $link = JournalLink::query()->notEnded()->forInbox($request->subject)->option()
            ->filter(fn (JournalLink $link): bool => $this->policy->delete($request->actor, $link));

        foreach ($link as $shared) {
            return $menu->withGroup(MenuGroupData::ofActions('leave', [self::leaving($shared)]));
        }

        return $menu;
    }

    /**
     * Leaving the chat of the link, once the user agrees to it.
     */
    private static function leaving(JournalLink $link): PageActionData
    {
        return PageActionData::post(__('journal-links.leave.label'), route('journal-links.leave', $link->id))
            ->withConfirm(__('journal-links.leave.confirm'))
            ->withConfirmLine(__('journal-links.leave.line'))
            ->withIcon(Icon::SignOut)
            ->asDangerous();
    }
}
