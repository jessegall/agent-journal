<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PanelListData;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Documents\Http\Requests\ChatReportsRequest;
use Domain\Documents\Http\Resolvers\ChatReportsResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the reports its agents handed in listed in the panel beside it.
 */
#[TypeScript]
#[PageRequest(ChatReportsRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatRecordsPanel', ChatDomain::class)]
#[ChildScreen('reports', 'chats.reports', 'documents.reports_panel.label', Icon::Documents, 51)]
#[EmptyNotice('documents.reports_panel.empty_notice.title', 'documents.reports_panel.empty_notice.text')]
final class ChatReportsPage extends ChatPanelPageLayout
{
    /**
     * The reports of the agents of the chat, read again as one of them hands in another.
     */
    #[Computed]
    public LiveProp|PanelListData $items {
        get => DataResolver::liveReadWithLateEvents($this->reports->resolve(...), $this->reports->reloadEvents(...));
    }

    #[Hidden, FromContainer(ChatReportsResolver::class)]
    public ChatReportsResolver $reports;
}
