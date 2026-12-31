<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Domain\Documents\Http\Requests\ChatDocumentShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a document docked in it read in the panel beside it.
 */
#[TypeScript]
#[SharedTab(ChatDocumentsPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('documents/{record}', 'chats.documents.show')]
#[PageRequest(ChatDocumentShowRequest::class)]
#[PanelComponent('exports/DocumentReading')]
final class ChatDocumentPage extends ChatRecordPanelPageLayout {}
