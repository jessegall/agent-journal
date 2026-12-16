<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Comments\Http\Filters\CommentListFilter;
use Domain\Comments\Models\Comment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

/**
 * @extends IndexTool<Comment>
 */
#[Description('comments.mcp.tools.index.description')]
final class IndexCommentsTool extends IndexTool
{
    protected string $name = 'comments_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Comment::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'comment' => $record->number,
            'record' => $record->record,
            'text' => $record->text,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return CommentListFilter::class;
    }
}
