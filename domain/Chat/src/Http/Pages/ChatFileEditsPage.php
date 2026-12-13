<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use Domain\Chat\Data\ChatFileEditData;
use Domain\Chat\Http\Layouts\ChatPageLayout;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Domain\Chat\Http\Resolvers\ChatFileEditsDataResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with its File edits panel beside it.
 */
#[TypeScript]
final class ChatFileEditsPage extends ChatPanelPageLayout
{
    public const string ROUTE = '/chats/{inbox}/file-edits';

    /**
     * The files the chat's agents changed, the newest first.
     *
     * @var list<ChatFileEditData>
     */
    #[DataCollectionOf(ChatFileEditData::class)]
    #[DataResolver(ChatFileEditsDataResolver::class, invalidatedBy: ChatPageLayout::CONVERSATION_EVENTS)]
    public LiveProp|array $items;

    #[Override]
    public static function key(): string
    {
        return 'edits';
    }

    #[Override]
    public static function label(): string
    {
        return __('chat.pages.file_edits.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::File;
    }

    #[Override]
    public static function route(): string
    {
        return 'chats.file-edits';
    }

    #[Override]
    public static function position(): int
    {
        return 30;
    }

    #[Override]
    public static function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::File,
            'title' => __('chat.pages.file_edits.empty_notice.title'),
            'text' => __('chat.pages.file_edits.empty_notice.text'),
        ]);
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/display/ChatFileEditPanel');
    }
}
