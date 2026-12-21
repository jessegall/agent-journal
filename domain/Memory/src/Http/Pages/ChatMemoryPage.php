<?php

declare(strict_types=1);

namespace Domain\Memory\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a memory of its agent read in the panel beside it.
 */
#[TypeScript]
#[SharedTab(ChatMemoriesPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('memories/{record}', 'chats.memories.show')]
final class ChatMemoryPage extends ChatRecordPanelPageLayout {}
