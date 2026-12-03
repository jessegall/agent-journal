<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Task;

use App\Projects\Contracts\ServedEnvironment;
use App\Search\Contracts\SearchProvider;
use App\Search\Contracts\TieredSearch;
use App\Search\Dtos\AdmittedConstraints;
use App\Search\Dtos\BodyMatch;
use App\Search\Dtos\HitIdentity;
use App\Search\Dtos\RefreshCandidates;
use App\Search\Dtos\SearchableBody;
use App\Search\Dtos\SearchBatch;
use App\Search\Dtos\SearchQuery;
use App\Search\Dtos\SearchResult;
use App\Search\Dtos\SearchWords;
use App\Search\Dtos\TieredSearchSource;
use App\Search\Enums\ScoreTier;
use App\Support\BoundedReadBuilder;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\Dtos\TaskBriefLocation;
use Domain\Tasks\Models\Task;

/**
 * Searches tasks through the shared bounded tiered search: a task reference such as task 2241 first, then the
 * title tiers, then the briefs, whose hits name the excerpt they were found at. Only tasks of the served environment
 * the reader's grant admits are read.
 */
final readonly class TaskSearchProvider implements SearchProvider
{
    public const int BLOCK_ROW_LIMIT = TieredSearch::BLOCK_ROW_LIMIT;

    public const int SEGMENT_CHARACTER_LIMIT = TieredSearch::SEGMENT_CHARACTER_LIMIT;

    private const int EXCERPT_CONTEXT_CHARACTERS = 60;

    public function __construct(
        private TaskSearchAccess $access,
        private TaskReferenceRecognizer $recognizer,
        private ServedEnvironment $environment,
        private TieredSearch $tiers,
    ) {}

    public function search(SearchQuery|RefreshCandidates $query): SearchBatch
    {
        $constraints = $this->access->constraints($query->reader);

        if ($constraints->recordIds->hasNoneAllowed()) {
            return SearchBatch::nothing();
        }

        return $this->tiers->search($query, new TieredSearchSource(
            admitted: fn () => $this->admitted($constraints),
            idColumn: 'id',
            titleColumn: 'title',
            columns: ['id', 'number', 'title', 'revision'],
            titleOf: fn (Task $task): string => $task->title,
            hitOf: self::hitOf(...),
            admitsOpen: fn (string $taskId) => $this->access->admitsOpen($query->reader, $taskId),
            referenceOf: fn (SearchQuery $asked, TieredSearchSource $tasks): SearchResult|null => $this->tiers
                ->numberedReference($asked, $this->recognizer, $tasks),
            body: new SearchableBody('brief', self::briefHit(...), self::currentLocation(...)),
        ));
    }

    /**
     * The tasks the reader may search: those of the served environment, limited to the admitted ids.
     *
     * @return BoundedReadBuilder<Task>
     */
    private function admitted(AdmittedConstraints $constraints): BoundedReadBuilder
    {
        return $constraints->narrow(Task::query()->inEnvironments($this->environment->environmentIds()));
    }

    private static function hitOf(Task $task, ScoreTier $tier): SearchResult
    {
        return SearchResult::shortened(
            "Task {$task->number} · {$task->title}",
            $tier === ScoreTier::Reference ? "Task {$task->number}" : $task->title,
            new RecordIdentity(Task::linkType(), $task->id),
            $tier,
        );
    }

    /**
     * A brief hit titled with the task, its excerpt the matching text with a little before it, at its excerpt.
     */
    private static function briefHit(Task $task, BodyMatch $match): SearchResult
    {
        $excerpt = $match->excerpt(self::EXCERPT_CONTEXT_CHARACTERS);

        return SearchResult::shortened(
            "Task {$task->number} · {$task->title}",
            $excerpt,
            new RecordIdentity(Task::linkType(), $task->id),
            ScoreTier::BodyContains,
            new TaskBriefLocation($task->revision, $match->characterOffset)->location(),
        );
    }

    /**
     * A held brief hit as it stands now: the same excerpt of an unchanged brief that still holds the words, while
     * the title still holds no tier; null when the excerpt is gone.
     */
    private static function currentLocation(
        Task $task,
        string $brief,
        HitIdentity $held,
        SearchWords $words,
    ): SearchResult|null {
        if ($held->locationId === null || ! TaskBriefLocation::isId($held->locationId)) {
            return null;
        }

        $location = TaskBriefLocation::fromId($held->locationId);

        if (! $location->isOpenIn($brief, $task->revision) || $words->titleTier($task->title) !== null) {
            return null;
        }

        $excerpt = $location->excerptOf($brief, $task->revision, self::SEGMENT_CHARACTER_LIMIT);

        if (! $words->isFoundIn($excerpt)) {
            return null;
        }

        $match = new BodyMatch($excerpt, $words->columnIn($excerpt), $location->characterOffset, 1);

        return self::briefHit($task, $match);
    }
}
