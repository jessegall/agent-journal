<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ListPageItemData;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Http\Resolvers\ChatQuestionItemsDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Questions panel beside it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[PanelComponent('components/panel/ChatQuestionsPanel')]
#[ChildScreen('questions', 'chats.questions', 'questions.panel.label', Icon::Speech, 50)]
#[EmptyNotice('questions.panel.empty_notice.title', 'questions.panel.empty_notice.text')]
final class QuestionsChatPage extends ChatPanelPageLayout
{
    /**
     * The questions put in the chat, the newest first.
     *
     * @var list<ListPageItemData>
     */
    #[DataCollectionOf(ListPageItemData::class)]
    #[DataResolver(ChatQuestionItemsDataResolver::class, reloadSignals: [
        ...ChatPageLayout::CONVERSATION_EVENTS,
        QuestionEvent::class,
    ])]
    public LiveProp|array $items;
}
