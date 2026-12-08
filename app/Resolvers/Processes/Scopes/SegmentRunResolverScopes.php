<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Scopes;

use App\Models\Support\JournalBuilder;
use App\Processes\Dtos\SegmentKey;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of SegmentRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait SegmentRunResolverScopes
{
    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ASSESSMENT_BATCH = self::scopeAssessmentBatch(...);

    /**
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_RUNS = self::scopeOfRuns(...);

    /**
     * Reads shellRequestId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SAMPLED_FOR = self::scopeSampledFor(...);

    /**
     * Reads ids (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CLEANING_BATCH = self::scopeCleaningBatch(...);

    /**
     * Reads operation (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_OPERATION = self::scopeOfOperation(...);

    /**
     * Reads node (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_NODE = self::scopeAtNode(...);

    public const Closure NEWEST_ATTEMPT_FIRST = self::scopeNewestAttemptFirst(...);

    /**
     * Reads runId (string) and node (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LATEST_ATTEMPT_AT = self::scopeLatestAttemptAt(...);

    /**
     * Reads attempt (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ATTEMPT = self::scopeWithAttempt(...);

    public const Closure STARTED_LAST_FIRST = self::scopeStartedLastFirst(...);

    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_PROCESS_RUN = self::scopeOfProcessRun(...);

    /**
     * Reads runId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_RUN_BATCH = self::scopeOfRunBatch(...);

    /**
     * Reads runId (string) and segment (SegmentKey) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_SEGMENT = self::scopeAtSegment(...);

    public const Closure WRITTEN_RECENTLY = self::scopeWrittenRecently(...);

    /**
     * Reads since (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_OUTPUT_SINCE = self::scopeWithOutputSince(...);

    public const Closure BY_SYNTAX_NODE_THEN_ATTEMPT = self::scopeBySyntaxNodeThenAttempt(...);

    public const Closure LAST_ATTEMPT_FIRST = self::scopeLastAttemptFirst(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_ID_PAGE = self::scopeOnIdPage(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_MOST = self::scopeAtMost(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAssessmentBatch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->assessmentBatch($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfRuns(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->ofRuns($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeSampledFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $shellRequestId) => $query->sampledFor($shellRequestId), $input->shellRequestId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCleaningBatch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->cleaningBatch($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfOperation(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $operation) => $query->ofOperation($operation), $input->operation);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtNode(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $node) => $query->atNode($node), $input->node);
    }

    public static function scopeNewestAttemptFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestAttemptFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeLatestAttemptAt(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId, int $node) => $query->latestAttemptAt($runId, $node), $input->runId, $input->node);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithAttempt(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $attempt) => $query->withAttempt($attempt), $input->attempt);
    }

    public static function scopeStartedLastFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->startedLastFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfProcessRun(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->ofProcessRun($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfRunBatch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->ofRunBatch($runId), $input->runId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtSegment(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $runId, SegmentKey $segment) => $query->atSegment($runId, $segment), $input->runId, $input->segment);
    }

    public static function scopeWrittenRecently(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->writtenRecently());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithOutputSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->withOutputSince($since), $input->since);
    }

    public static function scopeBySyntaxNodeThenAttempt(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->bySyntaxNodeThenAttempt());
    }

    public static function scopeLastAttemptFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->lastAttemptFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->onIdPage($page), $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtMost(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->atMost($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}
