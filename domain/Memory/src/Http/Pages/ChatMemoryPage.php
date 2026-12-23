<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Domain\Memory\Http\Requests\ChatMemoryShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a memory of its agent read in the panel beside it.
 */
#[TypeScript]
#[SharedTab(ChatMemoriesPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('memories/{record}', 'chats.memories.show')]
#[PageRequest(ChatMemoryShowRequest::class)]
final class ChatMemoryPage extends ChatRecordPanelPageLayout {}
