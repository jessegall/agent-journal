<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Cards;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Live\LateOptionalValue;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatCard;
use Domain\Integrations\Data\ChatIntegrationsData;
use Domain\Integrations\Data\ChatRepositoryPickerData;
use Domain\Integrations\Events\ChatRepositoryEvent;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Events\RepositoryRequestEvent;
use Domain\Integrations\Http\Requests\ChatIntegrationsRequest;
use Domain\Integrations\Http\Resolvers\ChatIntegrationsResolver;
use Domain\Integrations\Http\Resolvers\ChatRepositoryPickerResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the agents of a chat may use: the accounts with a control for each, and the repositories they reach. Its button has
 * no number, as how many there are asks nothing of anyone; it is marked while the viewer has to do something there.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PageRequest(ChatIntegrationsRequest::class)]
#[PanelComponent('components/panel/ChatIntegrationsPanel')]
#[EmptyNotice('integrations.frontend.chat_panel.empty.title', new Some('integrations.frontend.chat_panel.empty.text'))]
#[ChildCard(
    'integrations',
    'chats.integrations',
    'integrations.chat_panel.label',
    Icon::Connections,
    30,
    isInMenu: true,
)]
final class IntegrationsCard extends ChatCard
{
    #[Hidden, FromContainer(ChatIntegrationsResolver::class)]
    public ChatIntegrationsResolver $ownIntegrations;

    #[Hidden, FromContainer(ChatRepositoryPickerResolver::class)]
    public ChatRepositoryPickerResolver $pickable;

    /**
     * The accounts with what the agents may do with each, and the repositories they reach.
     */
    #[DataResolver(
        ChatIntegrationsResolver::class,
        reloadSignals: [IntegrationAccountEvent::class, ChatRepositoryEvent::class, RepositoryRequestEvent::class],
    )]
    public LiveProp|ChatIntegrationsData $integrations;

    /**
     * The repositories to put on the list, read once a user asks for them and again once a worker listed them.
     */
    #[Computed]
    public LateOptionalValue|ChatRepositoryPickerData $picker {
        get => DataResolver::optionalReadWithLateEvents($this->pickable->resolve(...), $this->pickable->events(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badge(): ChildCardBadgeData
    {
        return ChildCardBadgeData::from(['needsViewer' => $this->ownIntegrations->needsViewer()]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function badgeSignals(): array
    {
        return [IntegrationAccountEvent::class, RepositoryRequestEvent::class];
    }
}
