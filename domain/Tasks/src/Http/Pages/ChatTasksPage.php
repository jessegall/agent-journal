<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Tasks\Models\Task;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the tasks docked in it listed in the panel beside it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatTasksPage extends ChatRecordsPanelPageLayout
{
    #[Override]
    public static function key(): string
    {
        return 'tasks';
    }

    #[Override]
    public static function label(): string
    {
        return __('tasks.chat_panel.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Todos;
    }

    #[Override]
    public static function route(): string
    {
        return 'chats.tasks';
    }

    #[Override]
    public static function position(): int
    {
        return 80;
    }

    #[Override]
    public static function emptyNoticeTitle(): string
    {
        return __('tasks.chat_panel.empty_notice.title');
    }

    #[Override]
    public static function emptyNoticeText(): string
    {
        return __('tasks.chat_panel.empty_notice.text');
    }

    #[Override]
    public static function recordClass(): string
    {
        return Task::class;
    }

    #[Override]
    public static function recordPage(): string
    {
        return ChatTaskPage::class;
    }
}
