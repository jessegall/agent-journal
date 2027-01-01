<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Memory\Http\Requests\ChatMemoriesRequest;
use Domain\Memory\Models\Memory;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the memories of its agents listed in the panel beside it.
 */
#[TypeScript]
#[ListsRecords(Memory::class, 'memories.show')]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildScreen('memories', 'chats.memories', 'memory.chat_panel.label', Icon::Bulb, 30, isTab: false)]
#[EmptyNotice('memory.chat_panel.empty_notice.title', new Some('memory.chat_panel.empty_notice.text'))]
#[PageRequest(ChatMemoriesRequest::class)]
final class ChatMemoriesPage extends ChatRecordsPanelPageLayout {}
