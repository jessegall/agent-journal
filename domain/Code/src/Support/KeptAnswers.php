<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use Domain\Code\Data\CodeAnswerData;
use Domain\Projects\Dto\FilesPlace;
use Domain\Projects\Dto\ProjectQuestion;
use Illuminate\Cache\Repository;

/**
 * Keeps an answer that is too big for a broadcast for the moment the page needs to fetch it.
 */
final readonly class KeptAnswers
{
    private const int SECONDS = 60;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps the answer about the files there in place of an earlier one to the same question.
     */
    public function keep(FilesPlace $place, ProjectQuestion $question, CodeAnswerData $answer): void
    {
        $this->cache->put(self::keyOf($place, $question), $answer->toArray(), self::SECONDS);
    }

    /**
     * The answers that are still kept, as the page is sent them.
     *
     * @param  FilesPlace  $place
     * @param  list<ProjectQuestion>  $questions
     * @return list<array<string, mixed>>
     */
    public function answersTo(FilesPlace $place, array $questions): array
    {
        $keys = array_map(self::keyOf($place, ?), $questions);

        return array_values(array_filter($this->cache->many($keys)));
    }

    /**
     * The key of the answer to the question.
     */
    private static function keyOf(FilesPlace $place, ProjectQuestion $question): string
    {
        $digest = hash('sha256', "{$question->type->value}:{$question->path}");

        return "code.answer:{$place->key()}:{$digest}";
    }
}
