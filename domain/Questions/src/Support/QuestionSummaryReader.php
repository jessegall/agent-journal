<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Questions\Contracts\QuestionSummaryReader as QuestionSummaryReaderContract;
use Domain\Questions\Models\Question;
use Domain\Questions\Resolvers\QuestionResolver;

/**
 * Reads question rows as summaries.
 */
final readonly class QuestionSummaryReader implements QuestionSummaryReaderContract
{
    public function __construct(#[Resolver]
        private QuestionResolver $questionResolver) {}

    public function byIds(array $ids): array
    {
        return array_map(fn (Question $question) => $question->summary, $this->questionsOf($ids));
    }

    public function unanswered(int $limit): array
    {
        $questions = $this->questionResolver->unansweredNewestFirst($limit)->many()->resolve()->all();

        $items = array_values($questions);

        return array_map(fn (Question $question) => $question->summary, $items);
    }

    public function shownByIds(array $ids): array
    {
        return array_map(fn (Question $question) => $question->shown, $this->questionsOf($ids));
    }

    /**
     * @param  list<string>  $ids
     * @return list<Question>
     */
    private function questionsOf(array $ids): array
    {
        return array_values($this->questionResolver->collection(...$ids)->resolve()->all());
    }
}
