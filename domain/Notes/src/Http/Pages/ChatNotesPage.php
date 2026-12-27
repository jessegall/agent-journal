<?php

declare(strict_types=1);

namespace Domain\Notes\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Notes\Http\Requests\ChatNotesRequest;
use Domain\Notes\Models\Note;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the notes docked in it listed in the panel beside it: the page a note beside a chat goes back to.
 */
#[TypeScript]
#[ListsRecords(Note::class, 'notes.show')]
#[PageRequest(ChatNotesRequest::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[EmptyNotice('notes.chat_panel.empty_notice.title', 'notes.chat_panel.empty_notice.text')]
#[ChildScreen('notes', 'chats.notes', 'notes.chat_panel.label', Icon::Note, 55, isTab: false)]
final class ChatNotesPage extends ChatRecordsPanelPageLayout {}
