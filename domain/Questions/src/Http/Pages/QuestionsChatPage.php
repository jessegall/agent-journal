<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Http\Resolvers\ChatQuestionItemsDataResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its Questions panel beside it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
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

    #[Override]
    public static function key(): string
    {
        return 'questions';
    }

    #[Override]
    public static function label(): string
    {
        return __('questions.panel.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Speech;
    }

    #[Override]
    public static function route(): string
    {
        return 'chats.questions';
    }

    #[Override]
    public static function position(): int
    {
        return 50;
    }

    #[Override]
    public static function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => __('questions.panel.empty_notice.title'),
            'text' => __('questions.panel.empty_notice.text'),
        ]);
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/panel/ChatQuestionsPanel');
    }
}
