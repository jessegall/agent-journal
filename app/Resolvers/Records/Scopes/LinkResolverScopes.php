<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Closure;
use Illuminate\Database\Eloquent\Model;

/**
 * The scopes of LinkResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait LinkResolverScopes
{
    /**
     * Reads record (Model) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TOUCHING = self::scopeTouching(...);

    /**
     * Reads record (Model) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SHOWN_FOR = self::scopeShownFor(...);

    /**
     * Reads type (string) and id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TOUCHING_KEY = self::scopeTouchingKey(...);

    /**
     * Reads record (Model) and type (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_RECORD_TO_TYPE = self::scopeFromRecordToType(...);

    /**
     * Reads first (Model) and second (Model) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BETWEEN = self::scopeBetween(...);

    /**
     * Reads first (RecordIdentity) and second (RecordIdentity) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BETWEEN_KEYS = self::scopeBetweenKeys(...);

    /**
     * Reads records (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BETWEEN_RECORDS = self::scopeBetweenRecords(...);

    /**
     * Reads records (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TOUCHING_RECORDS = self::scopeTouchingRecords(...);

    /**
     * Reads source (Model) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_SOURCE = self::scopeFromSource(...);

    /**
     * Reads target (Model) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TO_TARGET = self::scopeToTarget(...);

    /**
     * Reads type (string) and id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_SOURCE_KEY = self::scopeWithSourceKey(...);

    /**
     * Reads type (string) and id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_TARGET_KEY = self::scopeWithTargetKey(...);

    /**
     * Reads type (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TO_TARGET_TYPE = self::scopeToTargetType(...);

    /**
     * Reads type (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_SOURCE_TYPE = self::scopeFromSourceType(...);

    /**
     * Reads column (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_SOURCE_COLUMN = self::scopeFromSourceColumn(...);

    public const Closure TARGET_IDS = self::scopeTargetIds(...);

    public const Closure SOURCE_IDS = self::scopeSourceIds(...);

    /**
     * Reads groups (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TO_TARGETS = self::scopeToTargets(...);

    /**
     * Reads groups (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_SOURCES = self::scopeFromSources(...);

    /**
     * Reads first (Model) and second (Model) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BETWEEN_EITHER_WAY = self::scopeBetweenEitherWay(...);

    /**
     * Reads groups (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_ANY_SOURCE = self::scopeFromAnySource(...);

    /**
     * Reads record (Model) and type (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FROM_RECORD_TO_TYPE_EITHER_WAY = self::scopeFromRecordToTypeEitherWay(...);

    /**
     * Reads groups (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TO_ANY_TARGET = self::scopeToAnyTarget(...);

    /**
     * Reads type (string) and id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TOUCHING_KEY_EITHER_WAY = self::scopeTouchingKeyEitherWay(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeTouching(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $record) => $query->touching($record), $input->record);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeShownFor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $record) => $query->shownFor($record), $input->record);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeTouchingKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->touchingKey($type, $id), $input->type, $input->id);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromRecordToType(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $record, string $type) => $query->fromRecordToType($record, $type), $input->record, $input->type);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeBetween(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $first, Model $second) => $query->between($first, $second), $input->first, $input->second);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeBetweenKeys(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $first, RecordIdentity $second) => $query->betweenKeys($first, $second), $input->first, $input->second);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeBetweenRecords(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->betweenRecords($records), $input->records);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeTouchingRecords(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->touchingRecords($records), $input->records);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromSource(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $source) => $query->fromSource($source), $input->source);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeToTarget(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $target) => $query->toTarget($target), $input->target);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithSourceKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->withSourceKey($type, $id), $input->type, $input->id);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithTargetKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->withTargetKey($type, $id), $input->type, $input->id);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeToTargetType(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->toTargetType($type), $input->type);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromSourceType(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->fromSourceType($type), $input->type);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromSourceColumn(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $column) => $query->fromSourceColumn($column), $input->column);
    }

    public static function scopeTargetIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->targetIds());
    }

    public static function scopeSourceIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->sourceIds());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeToTargets(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->toTargets($groups), $input->groups);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromSources(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->fromSources($groups), $input->groups);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeBetweenEitherWay(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $first, Model $second) => $query->betweenEitherWay($first, $second), $input->first, $input->second);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromAnySource(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->fromAnySource($groups), $input->groups);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFromRecordToTypeEitherWay(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Model $record, string $type) => $query->fromRecordToTypeEitherWay($record, $type), $input->record, $input->type);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeToAnyTarget(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->toAnyTarget($groups), $input->groups);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeTouchingKeyEitherWay(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->touchingKeyEitherWay($type, $id), $input->type, $input->id);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    public static function scopeAcrossProjects(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }

    public function touching(Model $record): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $record) => $query->touching($record), $record));
    }

    public function shownFor(Model $record): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $record) => $query->shownFor($record), $record));
    }

    public function touchingKey(string $type, string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->touchingKey($type, $id), $type, $id));
    }

    public function fromRecordToType(Model $record, string $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $record, string $type) => $query->fromRecordToType($record, $type), $record, $type));
    }

    public function between(Model $first, Model $second): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $first, Model $second) => $query->between($first, $second), $first, $second));
    }

    public function betweenKeys(RecordIdentity $first, RecordIdentity $second): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $first, RecordIdentity $second) => $query->betweenKeys($first, $second), $first, $second));
    }

    public function betweenRecords(array $records): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->betweenRecords($records), $records));
    }

    public function touchingRecords(array $records): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->touchingRecords($records), $records));
    }

    public function fromSource(Model $source): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $source) => $query->fromSource($source), $source));
    }

    public function toTarget(Model $target): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $target) => $query->toTarget($target), $target));
    }

    public function withSourceKey(string $type, string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->withSourceKey($type, $id), $type, $id));
    }

    public function withTargetKey(string $type, string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->withTargetKey($type, $id), $type, $id));
    }

    public function toTargetType(string $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->toTargetType($type), $type));
    }

    public function fromSourceType(string $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type) => $query->fromSourceType($type), $type));
    }

    public function fromSourceColumn(string $column): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $column) => $query->fromSourceColumn($column), $column));
    }

    public function targetIds(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->targetIds()));
    }

    public function sourceIds(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->sourceIds()));
    }

    public function toTargets(array $groups): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->toTargets($groups), $groups));
    }

    public function fromSources(array $groups): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->fromSources($groups), $groups));
    }

    public function betweenEitherWay(Model $first, Model $second): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $first, Model $second) => $query->betweenEitherWay($first, $second), $first, $second));
    }

    public function fromAnySource(array $groups): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->fromAnySource($groups), $groups));
    }

    public function fromRecordToTypeEitherWay(Model $record, string $type): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, Model $record, string $type) => $query->fromRecordToTypeEitherWay($record, $type), $record, $type));
    }

    public function toAnyTarget(array $groups): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $groups) => $query->toAnyTarget($groups), $groups));
    }

    public function touchingKeyEitherWay(string $type, string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->touchingKeyEitherWay($type, $id), $type, $id));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects()));
    }

    public function inProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $projectId));
    }

    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }
}
