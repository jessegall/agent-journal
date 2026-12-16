<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Documents\Models\Document;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the documents docked in it listed in the panel beside it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatDocumentsPage extends ChatRecordsPanelPageLayout
{
    #[Override]
    public static function key(): string
    {
        return 'documents';
    }

    #[Override]
    public static function label(): string
    {
        return __('documents.chat_panel.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Documents;
    }

    #[Override]
    public static function route(): string
    {
        return 'chats.documents';
    }

    #[Override]
    public static function position(): int
    {
        return 60;
    }

    #[Override]
    public static function emptyNoticeTitle(): string
    {
        return __('documents.chat_panel.empty_notice.title');
    }

    #[Override]
    public static function emptyNoticeText(): string
    {
        return __('documents.chat_panel.empty_notice.text');
    }

    #[Override]
    public static function recordClass(): string
    {
        return Document::class;
    }

    #[Override]
    public static function recordPage(): string
    {
        return ChatDocumentPage::class;
    }
}
