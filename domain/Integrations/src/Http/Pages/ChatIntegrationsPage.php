<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Integrations\Data\ChatIntegrationsData;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Http\Resolvers\ChatIntegrationsResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the integrations of its owner beside it, which its agents may use, and for the owner a switch on each
 * to let them do everything without asking.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatIntegrationsPanel')]
#[ChildScreen('integrations', 'chats.integrations', 'integrations.chat_panel.label', Icon::Connections, 95)]
#[EmptyNotice('integrations.frontend.chat_panel.empty.title', 'integrations.frontend.chat_panel.empty.text')]
final class ChatIntegrationsPage extends ChatPanelPageLayout
{
    /**
     * The owner's integrations, and whether the viewer may change what the agents may do with them.
     */
    #[DataResolver(ChatIntegrationsResolver::class, reloadSignals: [IntegrationAccountEvent::class])]
    public LiveProp|ChatIntegrationsData $integrations;
}
