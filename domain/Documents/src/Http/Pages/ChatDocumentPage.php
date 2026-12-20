<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildAddress;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a document docked in it read in the panel beside it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('documents/{record}', 'chats.documents.show')]
final class ChatDocumentPage extends ChatRecordPanelPageLayout
{
    #[Override]
    public static function route(): string
    {
        return 'chats.documents.show';
    }

    #[Override]
    public static function listPage(): string
    {
        return ChatDocumentsPage::class;
    }
}
