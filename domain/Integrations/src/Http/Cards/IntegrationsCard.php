<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Cards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatCard;
use Domain\Integrations\Data\ChatIntegrationsData;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Http\Requests\ChatIntegrationsRequest;
use Domain\Integrations\Http\Resolvers\ChatIntegrationsResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The integrations of a chat's owner, which its agents may use, and for the owner a switch on each to let them do
 * everything without asking. Its button has no number, as how many there are asks nothing of anyone; it is marked while
 * the owner has to sign in to one.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatIntegrationsPanel')]
#[EmptyNotice('integrations.frontend.chat_panel.empty.title', 'integrations.frontend.chat_panel.empty.text')]
#[ChildCard(
    'integrations',
    'chats.integrations',
    'integrations.chat_panel.label',
    Icon::Connections,
    30,
    staysOnPhone: false,
)]
#[PageRequest(ChatIntegrationsRequest::class)]
final class IntegrationsCard extends ChatCard
{
    #[Hidden, FromContainer(ChatIntegrationsResolver::class)]
    public ChatIntegrationsResolver $ownIntegrations;

    /**
     * The owner's integrations, and whether the viewer may change what the agents may do with them.
     */
    #[DataResolver(ChatIntegrationsResolver::class, reloadSignals: [IntegrationAccountEvent::class])]
    public LiveProp|ChatIntegrationsData $integrations;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badge(): ChildCardBadgeData
    {
        return ChildCardBadgeData::from(['needsViewer' => $this->ownIntegrations->needsSignIn()]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function badgeSignals(): array
    {
        return [IntegrationAccountEvent::class];
    }
}
