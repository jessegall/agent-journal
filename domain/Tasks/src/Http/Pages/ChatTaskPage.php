<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a task docked in it read in the panel beside it.
 */
#[TypeScript]
#[SharedTab(ChatTasksPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('tasks/{record}', 'chats.tasks.show')]
final class ChatTaskPage extends ChatRecordPanelPageLayout {}
