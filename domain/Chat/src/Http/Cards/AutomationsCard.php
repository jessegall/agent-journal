<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Cards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Events\AutomationEvent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Data\ChatAutomationsData;
use Domain\Chat\Http\Layouts\ChatCard;
use Domain\Chat\Http\Requests\ChatAutomationsRequest;
use Domain\Chat\Http\Resolvers\ChatAutomationsResolver;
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
#[RequiresOptionalDomain(AutomationDomain::class)]
#[PanelComponent('components/panel/ChatAutomationsPanel')]
#[EmptyNotice('chat.automations.empty_notice.title', 'chat.automations.empty_notice.text')]
#[ChildCard('automations', 'chats.automations', 'chat.automations.label', Icon::Effort, 20)]
#[PageRequest(ChatAutomationsRequest::class)]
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
    public function badgeSignals(): array
    {
        return [AutomationEvent::class];
    }
}
