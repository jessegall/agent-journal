<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Reminders\Http\Filters\ReminderListFilter;
use Domain\Reminders\Models\Reminder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Reminder>
 */
#[Name('reminders_index')]
#[Description('reminders.mcp.tools.index.description')]
final class IndexRemindersTool extends IndexTool
{
    #[Override]
    protected function query(Request $request): Builder
    {
        return Reminder::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'title' => $record->title,
            'due' => $record->due_at->toIso8601String(),
            'status' => $record->status->value,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return ReminderListFilter::class;
    }
}
