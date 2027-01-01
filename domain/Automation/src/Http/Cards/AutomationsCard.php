<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Cards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Automation\Data\ChatAutomationsData;
use Domain\Automation\Data\ChatDraftsData;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Http\Requests\ChatAutomationsRequest;
use Domain\Automation\Http\Resolvers\ChatAutomationsResolver;
use Domain\Automation\Http\Resolvers\ChatDraftsResolver;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatCard;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the journal does by itself in a chat: how many automations there are on the button, and in the card each of them
 * with the form that makes and changes one.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PageRequest(ChatAutomationsRequest::class)]
#[PanelComponent('components/panel/ChatAutomationsPanel')]
#[EmptyNotice('automation.chat.empty_notice.title', new Some('automation.chat.empty_notice.text'))]
#[ChildCard('automations', 'chats.automations', 'automation.chat.label', Icon::Effort, 20)]
final class AutomationsCard extends ChatCard
{
    #[Hidden, FromContainer(ChatAutomationsResolver::class)]
    public ChatAutomationsResolver $ownAutomations;

    /**
     * The automations of the chat, the newest first.
     */
    #[DataResolver(ChatAutomationsResolver::class, reloadSignals: [AutomationEvent::class])]
    public LiveProp|ChatAutomationsData $automations;

    /**
     * The drafts of the chat, read again as anybody changes one and as an agent starts or stops writing.
     */
    #[DataResolver(ChatDraftsResolver::class, reloadSignals: [AutomationDraftEvent::class, DriverRunShownEvent::class])]
    public LiveProp|ChatDraftsData $drafts;

    /**
     * The address of the chat with this card open.
     */
    public static function hrefIn(string $inboxId): string
    {
        return route(ChildCard::of(self::class)->route, $inboxId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badge(): ChildCardBadgeData
    {
        return $this->ownAutomations->badge();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function badgeSignals(): array
    {
        return [AutomationEvent::class];
    }
}
