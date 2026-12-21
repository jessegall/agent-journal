<?php

declare(strict_types=1);

namespace Domain\Tasks\Marks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ToolMark;
use Domain\Tasks\Jobs\MarkNewTask;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;
use Override;

/**
 * The mark of a task an agent created, which stands in the chat and opens the task.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final class CreatedTaskMark extends ToolMark
{
    /**
     * The key of the mark.
     */
    public const string KEY = 'tasks.created';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function line(): string
    {
        return __('tasks.mark.created');
    }

    #[Override]
    public function icon(): Icon
    {
        return Icon::Todos;
    }

    #[Override]
    public function tools(): array
    {
        return [CreateTaskTool::class];
    }

    #[Override]
    public function opensPanel(): bool
    {
        return true;
    }

    #[Override]
    public function isInline(): bool
    {
        return true;
    }

    #[Override]
    public function groupLine(): Option
    {
        return new Some(__('tasks.mark.created_group'));
    }

    #[Override]
    public function writer(): Option
    {
        return new Some(MarkNewTask::class);
    }
}
