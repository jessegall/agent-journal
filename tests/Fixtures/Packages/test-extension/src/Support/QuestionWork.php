<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Questions\Contracts\QuestionContract;
use Domain\Questions\Contracts\QuestionsApi;
use Domain\Questions\QuestionFilters;
use Domain\Questions\QuestionsDomain;
use Illuminate\Support\Collection;

/**
 * Reads the answers the agents got, and withdraws the questions whose answer is not needed any more.
 */
#[RequiresOptionalDomain(QuestionsDomain::class)]
final readonly class QuestionWork
{
    /**
     * The most answers read at once.
     */
    private const int MOST_ANSWERS = 20;

    public function __construct(private QuestionsApi $questions) {}

    /**
     * The answered questions the agents asked, newest first, so each of them reads the answers word for word.
     *
     * @param  list<string>  $agentActorIds
     * @return Collection<string, covariant QuestionContract>
     */
    public function answersTo(array $agentActorIds): Collection
    {
        $filters = QuestionFilters::askedBy($agentActorIds)->answered()->limit(self::MOST_ANSWERS);

        return $this->questions->findMany($filters);
    }

    /**
     * Withdraws the question, as the note it was about is done.
     */
    public function close(string $questionId): void
    {
        $this->questions->withdraw($questionId, __('test_extension.question_closed'));
    }
}
