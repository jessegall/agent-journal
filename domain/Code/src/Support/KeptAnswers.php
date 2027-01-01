<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * Keeps the answer about the files there to the read of that name.
     *
     * @param  FilesPlace  $place
     * @param  ProjectQuestion  $question
     * @param  CodeAnswerData  $answer
     * @param  Option<string>  $readName
     */
    public function keep(
        FilesPlace $place,
        ProjectQuestion $question,
        CodeAnswerData $answer,
        Option $readName = new None(),
    ): void {
        $this->cache->put(self::keyOf($place, $readName, $question), $answer->toArray(), self::SECONDS);
    }

    /**
     * The answers to the read of that name that are still kept, as the page is sent them.
     *
     * @param  FilesPlace  $place
     * @param  list<ProjectQuestion>  $questions
     * @param  Option<string>  $readName
     * @return list<array<string, mixed>>
     */
    public function answersTo(FilesPlace $place, array $questions, Option $readName = new None()): array
    {
        $keys = array_map(self::keyOf($place, $readName, ?), $questions);

        return array_values(array_filter($this->cache->many($keys)));
    }

    /**
     * The key of the answer to the question of that read.
     *
     * @param  FilesPlace  $place
     * @param  Option<string>  $readName
     * @param  ProjectQuestion  $question
     * @return string
     */
    private static function keyOf(FilesPlace $place, Option $readName, ProjectQuestion $question): string
    {
        $asked = [$readName->getOrElse(null), $question->type->value, $question->path];
        $digest = hash('sha256', json_encode($asked, JSON_THROW_ON_ERROR));

        return "code.answer:{$place->key()}:{$digest}";
    }
}
