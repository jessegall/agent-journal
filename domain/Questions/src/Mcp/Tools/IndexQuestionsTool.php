<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Mcp\IndexTool;
use Domain\Questions\Http\Filters\QuestionListFilter;
use Domain\Questions\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

/**
 * @extends IndexTool<Question>
 */
#[Description('questions.mcp.tools.index.description')]
final class IndexQuestionsTool extends IndexTool
{
    protected string $name = 'questions_index';

    #[Override]
    protected function query(Request $request): Builder
    {
        return Question::query()->newestNumberFirst();
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        return [
            'question' => $record->number,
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
