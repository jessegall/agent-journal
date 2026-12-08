<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of SegmentRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SegmentRunResolverScopes
{
    public const Closure ASSESSMENT_BATCH = self::scopeAssessmentBatch(...);

    public const Closure OF_RUNS = self::scopeOfRuns(...);

    public const Closure CLEANING_BATCH = self::scopeCleaningBatch(...);

    public const Closure OF_OPERATION = self::scopeOfOperation(...);

    public const Closure AT_NODE = self::scopeAtNode(...);

    public const Closure NEWEST_ATTEMPT_FIRST = self::scopeNewestAttemptFirst(...);

    public const Closure LATEST_ATTEMPT_AT = self::scopeLatestAttemptAt(...);

    public const Closure WITH_ATTEMPT = self::scopeWithAttempt(...);

    public const Closure STARTED_LAST_FIRST = self::scopeStartedLastFirst(...);

    public const Closure OF_PROCESS_RUN = self::scopeOfProcessRun(...);

    public const Closure WRITTEN_RECENTLY = self::scopeWrittenRecently(...);

    public const Closure WITH_OUTPUT_SINCE = self::scopeWithOutputSince(...);

    public const Closure BY_SYNTAX_NODE_THEN_ATTEMPT = self::scopeBySyntaxNodeThenAttempt(...);

    public const Closure LAST_ATTEMPT_FIRST = self::scopeLastAttemptFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAssessmentBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->assessmentBatch($runId), $input->runId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfRuns(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofRuns($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCleaningBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->cleaningBatch($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfOperation(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $operation) => $query->ofOperation($operation), $input->operation);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAtNode(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $node) => $query->atNode($node), $input->node);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestAttemptFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestAttemptFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLatestAttemptAt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId, int $node) => $query->latestAttemptAt($runId, $node), $input->runId, $input->node);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithAttempt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $attempt) => $query->withAttempt($attempt), $input->attempt);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeStartedLastFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->startedLastFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfProcessRun(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->ofProcessRun($runId), $input->runId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWrittenRecently(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->writtenRecently());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithOutputSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->withOutputSince($since), $input->since);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeBySyntaxNodeThenAttempt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->bySyntaxNodeThenAttempt());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLastAttemptFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->lastAttemptFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
