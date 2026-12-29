<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\IndexTool;
use Domain\Comments\Http\Filters\CommentListFilter;
use Domain\Comments\Models\Comment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Comment>
 */
#[Name('comments_index')]
#[Description('comments.mcp.tools.index.description')]
final class IndexCommentsTool extends IndexTool
{
    public function __construct(private readonly CurrentActor $current, private readonly ActorUserReader $users) {}

    #[Override]
    protected function query(Request $request): Builder
    {
        $actor = $this->users->withUser($this->current->actor());

        return Comment::query()->visibleTo($actor)->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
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
