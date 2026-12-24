<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Domain\Notes\Http\Requests\ChatNoteShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a note read in the panel beside it.
 */
#[TypeScript]
#[SharedTab(ChatNotesPage::class)]
#[PageRequest(ChatNoteShowRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('notes/{record}', 'chats.notes.show')]
final class ChatNotePage extends ChatRecordPanelPageLayout {}
