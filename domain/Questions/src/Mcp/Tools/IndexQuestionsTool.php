<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\IndexTool;
use Domain\Questions\Http\Filters\QuestionListFilter;
use Domain\Questions\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * @extends IndexTool<Question>
 */
#[Name('questions_index')]
#[Description('questions.mcp.tools.index.description')]
final class IndexQuestionsTool extends IndexTool
{
    public function __construct(private readonly CurrentActor $current) {}

    #[Override]
    protected function query(Request $request): Builder
    {
        return Question::query()->visibleTo($this->current->actor())->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'title' => $record->title,
            'status' => $record->status->value,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return QuestionListFilter::class;
    }
}
