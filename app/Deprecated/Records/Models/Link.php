<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Concerns\BuildsJournalQueries;
use App\Deprecated\Models\Support\Contracts\EventSource;
use App\Deprecated\Models\Support\Contracts\Identifiable;
use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\HasUlidKey;
use App\Deprecated\Models\Support\Project\ProjectOrGlobalMembership;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Exceptions\CrossProjectEdge;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\Concerns\CountsPivotLoads;
use App\Deprecated\Records\Concerns\RaisesEvents;
use App\Deprecated\Records\Events\LinkRemoved;
use App\Deprecated\Records\Models\Concerns\Api\LinkRelationApi;
use App\Deprecated\Sharing\Models\ShareMember;
use App\Deprecated\Support\Concerns\OrdersById;
use App\Deprecated\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $id
 * @property string $source_type
 * @property string $source_id
 * @property string $target_type
 * @property string $target_id
 * @property string|null $project_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Project|null $project
 * @property-read Collection<int, ShareMember> $shareMembers
 * @property-read int|null $share_members_count
 * @property-read Model $source
 * @property-read Model $target
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('links')]
final class Link extends MorphPivot implements EventSource, Identifiable, LockingModel, ProjectOwned, RootModel
{
    use BuildsJournalQueries;
    use CountsPivotLoads;
    use HasUlidKey;
    use Linkable;
    use LinkRelationApi;
    use OrdersById;
    use ProjectOrGlobalMembership;
    use RaisesEvents;

    /**
     * The most links a record's linked cards show.
     */
    public const int MOST_SHOWN = 200;

    /**
     * A pivot opens every attribute by default; this one stays closed, as every model writes its columns as properties.
     *
     * @var list<string>
     */
    protected $guarded = ['*'];

    // ----------[ Constructors ]----------

    /**
     * The link between the two models, of the project of the end that has one; two ends of different projects are never
     * linked. The caller links them only when they are not linked yet in either direction.
     *
     * @throws CrossProjectEdge
     */
    public static function createForModels(Model $source, Model $target): self
    {
        $owner = self::ownerOfEnds($source, $target);
        $link = new self();
        $link->setEnds($source, $target, $owner);
        $link->save();

        return $link;
    }

    /**
     * A link stored as given, between two records named by their link type and id, of the owner given.
     */
    public static function create(
        string $sourceType,
        string $sourceId,
        string $targetType,
        string $targetId,
        ProjectOwner $owner,
    ): self {
        $link = new self();
        $link->source_type = $sourceType;
        $link->source_id = $sourceId;
        $link->target_type = $targetType;
        $link->target_id = $targetId;
        $link->assignOwner($owner);
        $link->save();

        return $link;
    }

    /**
     * The link between a model and a record named only by its link alias and id, of the model's project; the named
     * record is never loaded. The caller links them only when they are not linked yet.
     */
    public static function createForKey(Model $source, string $targetType, string $targetId): self
    {
        $sourceType = $source->getMorphClass();
        $sourceId = (string) $source->getKey();
        $owner = self::ownerOf($source);

        return self::create(
            $sourceType,
            $sourceId,
            $targetType,
            $targetId,
            $owner,
        );
    }

    // ----------[ Mutations ]----------

    /**
     * Deletes this link; what rested on it is told by whoever removed it.
     */
    public function remove(): void
    {
        $this->delete();
        $this->raise(new LinkRemoved($this->id));
    }

    // ----------[ Getters ]----------

    /**
     * The record on the other side of this link from the one given, by its link alias and id.
     *
     * @return array{string, string}
     */
    public function otherSideFrom(Model $record): array
    {
        return $this->otherSideFromKey($record->getMorphClass(), (string) $record->getKey());
    }

    /**
     * The record on the other side of this link from the record of this link alias and id.
     *
     * @return array{string, string}
     */
    public function otherSideFromKey(string $type, string $id): array
    {
        $isSource = $this->source_type === $type && $this->source_id === $id;

        if ($isSource) {
            return [
                $this->target_type,
                $this->target_id,
            ];
        }

        return [
            $this->source_type,
            $this->source_id,
        ];
    }

    // ----------[ Relations ]----------

    /**
     * @return MorphTo<Model, $this>
     */
    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /**
     * @return HasMany<ShareMember, $this>
     */
    public function shareMembers(): HasMany
    {
        return $this->hasMany(ShareMember::class, 'link_id');
    }

    // ----------[ Internals ]----------

    /**
     * The owner a link between the two ends takes: the project of the end that has one, Global when neither has.
     *
     * @throws CrossProjectEdge when the ends are of two projects
     */
    private static function ownerOfEnds(Model $source, Model $target): ProjectOwner
    {
        if (self::hasProjectBoundTarget($source, $target)) {
            $target->assertSameProjectAs($source);
        }

        $sourceOwner = self::ownerOf($source);

        if ($sourceOwner->isGlobal()) {
            return self::ownerOf($target);
        }

        return $sourceOwner;
    }

    /**
     * The project of a record; a record no project owns counts as Global.
     */
    private static function ownerOf(Model $record): ProjectOwner
    {
        if (self::isProjectOwned($record)) {
            return $record->projectOwner();
        }

        return ProjectOwner::global();
    }

    private function setEnds(Model $source, Model $target, ProjectOwner $owner): void
    {
        $this->source_type = $source->getMorphClass();
        $this->source_id = $source->getKey();
        $this->target_type = $target->getMorphClass();
        $this->target_id = $target->getKey();
        $this->assignOwner($owner);
    }

    // ----------[ Queries ]----------

    public static function canLink(Model $source, Model $target): bool
    {
        $sourceOwner = self::ownerOf($source);

        return $sourceOwner->isGlobal() || $sourceOwner->canJoin(self::ownerOf($target));
    }

    // ----------[ Scopes ]----------

    /**
     * Every link with this record on either side.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function touching(Builder $query, Model $record): void
    {
        $query->touchingKey($record->getMorphClass(), (string) $record->getKey());
    }

    /**
     * The links with this record on either side, as many as its linked cards show.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function shownFor(Builder $query, Model $record): void
    {
        $query->touching($record)->limit(self::MOST_SHOWN);
    }

    /**
     * Every link with the record of this link alias and id on either side.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function touchingKey(Builder $query, string $type, string $id): void
    {
        $query->where(fn (Builder $either) => $either->touchingKeyEitherWay($type, $id));
    }

    /**
     * Every link between this record and a record of the given link alias, in either direction.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function fromRecordToType(Builder $query, Model $record, string $type): void
    {
        $query->where(fn (Builder $either) => $either->fromRecordToTypeEitherWay($record, $type));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function between(Builder $query, Model $first, Model $second): void
    {
        $query->where(fn (Builder $either) => $either->betweenEitherWay($first, $second));
    }

    /**
     * The links between two records named by their link type and id, in either direction.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function betweenKeys(Builder $query, RecordIdentity $first, RecordIdentity $second): void
    {
        $query
            ->where(fn (Builder $forward) => $forward
                ->withSourceKey($first->type, $first->id)
                ->withTargetKey($second->type, $second->id))
            ->orWhere(fn (Builder $backward) => $backward
                ->withSourceKey($second->type, $second->id)
                ->withTargetKey($first->type, $first->id));
    }

    /** @param Builder<self> $query
     * @param  array<string, Model>  $records
     */
    #[Scope, ResolverNarrowing]
    protected function betweenRecords(Builder $query, array $records): void
    {
        $groups = self::groupEndpoints($records);
        $query->acrossProjects()->fromSources($groups)->toTargets($groups);
    }

    /** @param Builder<self> $query
     * @param  array<string, Model>  $records
     */
    #[Scope, ResolverNarrowing]
    protected function touchingRecords(Builder $query, array $records): void
    {
        $groups = self::groupEndpoints($records);

        $query->acrossProjects()->where(
            fn (Builder $either) => $either->fromSources($groups)->orWhere->toTargets($groups),
        );
    }

    /**
     * @param  array<string, Model>  $records
     * @return array<string, list<RecordIdentity>>
     */
    private static function groupEndpoints(array $records): array
    {
        $endpoints = array_map(fn (Model $record) => new RecordIdentity(
            $record->getMorphClass(),
            (string) $record->getKey(),
        ), $records);

        return RecordIdentity::groupedByType(array_values($endpoints));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromSource(Builder $query, Model $source): void
    {
        $query->withSourceKey($source->getMorphClass(), (string) $source->getKey());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toTarget(Builder $query, Model $target): void
    {
        $query->withTargetKey($target->getMorphClass(), (string) $target->getKey());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSourceKey(Builder $query, string $type, string $id): void
    {
        $query->where('source_type', $type)->where('source_id', $id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withTargetKey(Builder $query, string $type, string $id): void
    {
        $query->where('target_type', $type)->where('target_id', $id);
    }

    /**
     * The links whose target is of the type.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function toTargetType(Builder $query, string $type): void
    {
        $query->where('target_type', $type);
    }

    /**
     * The links whose source is of the type.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromSourceType(Builder $query, string $type): void
    {
        $query->where('source_type', $type);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromSourceColumn(Builder $query, string $column): void
    {
        $query->whereColumn('source_id', $column);
    }

    /**
     * Only the target of each row, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function targetIds(Builder $query): void
    {
        $query->select('target_id');
    }

    /**
     * Only the source of each row, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function sourceIds(Builder $query): void
    {
        $query->select('source_id');
    }

    /**
     * @param  Builder<self>  $query
     * @param  array<string, list<RecordIdentity>>  $groups
     */
    #[Scope]
    protected function toTargets(Builder $query, array $groups): void
    {
        $query->where(static fn (Builder $targets) => $targets->toAnyTarget($groups));
    }

    /**
     * @param  Builder<self>  $query
     * @param  array<string, list<RecordIdentity>>  $groups
     */
    #[Scope]
    protected function fromSources(Builder $query, array $groups): void
    {
        $query->where(static fn (Builder $sources) => $sources->fromAnySource($groups));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function betweenEitherWay(Builder $query, Model $first, Model $second): void
    {
        $query
            ->where(fn (Builder $forward) => $forward->fromSource($first)->toTarget($second))
            ->orWhere(fn (Builder $backward) => $backward->fromSource($second)->toTarget($first));
    }

    /**
     * @param  Builder<self>  $query
     * @param  array<string, list<RecordIdentity>>  $groups
     */
    #[Scope]
    protected function fromAnySource(Builder $query, array $groups): void
    {
        foreach ($groups as $type => $records) {
            $query->orWhere(static fn (Builder $pair) => $pair
                ->fromSourceType($type)->whereIn('source_id', array_column($records, 'id')));
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromRecordToTypeEitherWay(Builder $query, Model $record, string $type): void
    {
        $query
            ->where(fn (Builder $forward) => $forward->fromSource($record)->where('target_type', $type))
            ->orWhere(fn (Builder $backward) => $backward->toTarget($record)->where('source_type', $type));
    }

    /**
     * @param  Builder<self>  $query
     * @param  array<string, list<RecordIdentity>>  $groups
     */
    #[Scope]
    protected function toAnyTarget(Builder $query, array $groups): void
    {
        foreach ($groups as $type => $records) {
            $query->orWhere(static fn (Builder $pair) => $pair
                ->toTargetType($type)->whereIn('target_id', array_column($records, 'id')));
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function touchingKeyEitherWay(Builder $query, string $type, string $id): void
    {
        $query
            ->where(fn (Builder $source) => $source->where('source_type', $type)->where('source_id', $id))
            ->orWhere(fn (Builder $target) => $target->where('target_type', $type)->where('target_id', $id));
    }

    /** @phpstan-assert-if-true ProjectOwned $record */
    private static function isProjectOwned(Model $record): bool
    {
        return $record instanceof ProjectOwned;
    }

    /**
     * @phpstan-assert-if-true =ProjectOwned $source
     * @phpstan-assert-if-true =ProjectOwned $target
     */
    private static function hasProjectBoundTarget(Model $source, Model $target): bool
    {
        return $source instanceof ProjectOwned && $target instanceof ProjectOwned && ! $target->projectOwner()->isGlobal();
    }
}
