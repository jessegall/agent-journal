<?php

declare(strict_types=1);

namespace Domain\Questions\Contracts;

use Domain\Questions\Dtos\QuestionSummary;
use Domain\Questions\Support\ShownQuestion;

/**
 * Reads questions as summaries for the domains that show them, without handing out the question rows.
 */
interface QuestionSummaryReader
{
    /**
     * The summaries of the questions with these ids that exist.
     *
     * @param  list<string>  $ids
     * @return list<QuestionSummary>
     */
    public function byIds(array $ids): array;

    /**
     * The newest questions nobody has answered yet, at most the limit.
     *
     * @return list<QuestionSummary>
     */
    public function unanswered(int $limit): array;

    /**
     * The questions with these ids that exist, whole: text, options, target and answer.
     *
     * @param  list<string>  $ids
     * @return list<ShownQuestion>
     */
    public function shownByIds(array $ids): array;
}
