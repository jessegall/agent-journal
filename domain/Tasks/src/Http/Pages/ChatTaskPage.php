<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildAddress;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a task docked in it read in the panel beside it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('tasks/{record}', 'chats.tasks.show')]
final class ChatTaskPage extends ChatRecordPanelPageLayout
{
    #[Override]
    public static function route(): string
    {
        return 'chats.tasks.show';
    }

    #[Override]
    public static function listPage(): string
    {
        return ChatTasksPage::class;
    }
}
