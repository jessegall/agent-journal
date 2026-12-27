<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Documents\Http\Requests\ChatDocumentsRequest;
use Domain\Documents\Models\Document;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the documents docked in it listed in the panel beside it.
 */
#[TypeScript]
#[ListsRecords(Document::class, 'documents.show')]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildScreen('documents', 'chats.documents', 'documents.chat_panel.label', Icon::Documents, 50)]
#[EmptyNotice('documents.chat_panel.empty_notice.title', 'documents.chat_panel.empty_notice.text')]
#[PageRequest(ChatDocumentsRequest::class)]
final class ChatDocumentsPage extends ChatRecordsPanelPageLayout {}
