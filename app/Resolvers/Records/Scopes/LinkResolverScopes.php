<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The scopes of LinkResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait LinkResolverScopes
{
    public const Closure TOUCHING = self::scopeTouching(...);

    public const Closure TOUCHING_KEY = self::scopeTouchingKey(...);

    public const Closure FROM_RECORD_TO_TYPE = self::scopeFromRecordToType(...);

    public const Closure BETWEEN = self::scopeBetween(...);

    public const Closure BETWEEN_RECORDS = self::scopeBetweenRecords(...);

    public const Closure TOUCHING_RECORDS = self::scopeTouchingRecords(...);

    public const Closure WITH_SOURCE = self::scopeWithSource(...);

    public const Closure WITH_TARGET = self::scopeWithTarget(...);

    public const Closure WITH_SOURCE_KEY = self::scopeWithSourceKey(...);

    public const Closure WITH_TARGET_KEY = self::scopeWithTargetKey(...);

    public const Closure TO_TARGET_TYPE = self::scopeToTargetType(...);

    public const Closure FROM_SOURCE_TYPE = self::scopeFromSourceType(...);

    public const Closure FROM_SOURCE_COLUMN = self::scopeFromSourceColumn(...);

    public const Closure TARGET_IDS = self::scopeTargetIds(...);

    public const Closure SOURCE_IDS = self::scopeSourceIds(...);

    public const Closure TO_TARGETS = self::scopeToTargets(...);

    public const Closure FROM_SOURCES = self::scopeFromSources(...);

    public const Closure BETWEEN_EITHER_WAY = self::scopeBetweenEitherWay(...);

    public const Closure FROM_ANY_SOURCE = self::scopeFromAnySource(...);

    public const Closure FROM_RECORD_TO_TYPE_EITHER_WAY = self::scopeFromRecordToTypeEitherWay(...);

    public const Closure TO_ANY_TARGET = self::scopeToAnyTarget(...);

    public const Closure TOUCHING_KEY_EITHER_WAY = self::scopeTouchingKeyEitherWay(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeTouching(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $record) => $query->touching($record), $input->record);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeTouchingKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->touchingKey($type, $id), $input->type, $input->id);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFromRecordToType(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $record, string $type) => $query->fromRecordToType($record, $type), $input->record, $input->type);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeBetween(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $first, Model $second) => $query->between($first, $second), $input->first, $input->second);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeBetweenRecords(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->betweenRecords($records), $input->records);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeTouchingRecords(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->touchingRecords($records), $input->records);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithSource(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $source) => $query->withSource($source), $input->source);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithTarget(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $target) => $query->withTarget($target), $input->target);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithSourceKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->withSourceKey($type, $id), $input->type, $input->id);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithTargetKey(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->withTargetKey($type, $id), $input->type, $input->id);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeToTargetType(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->toTargetType($type), $input->type);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFromSourceType(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->fromSourceType($type), $input->type);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFromSourceColumn(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $column) => $query->fromSourceColumn($column), $input->column);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeTargetIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->targetIds());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSourceIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->sourceIds());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeToTargets(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->toTargets($groups), $input->groups);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFromSources(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->fromSources($groups), $input->groups);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeBetweenEitherWay(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $first, Model $second) => $query->betweenEitherWay($first, $second), $input->first, $input->second);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFromAnySource(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->fromAnySource($groups), $input->groups);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFromRecordToTypeEitherWay(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $record, string $type) => $query->fromRecordToTypeEitherWay($record, $type), $input->record, $input->type);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeToAnyTarget(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->toAnyTarget($groups), $input->groups);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeTouchingKeyEitherWay(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->touchingKeyEitherWay($type, $id), $input->type, $input->id);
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
    public static function scopeAcrossProjects(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }
}
