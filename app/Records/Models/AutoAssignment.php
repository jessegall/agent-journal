<?php

declare(strict_types=1);

namespace App\Records\Models;

use App\Actors\ActorReference;
use App\Assignments\CursorPage;
use App\Assignments\Exceptions\AssignmentTypeUnavailable;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Records\Events\AutoAssignmentConfigured;
use App\Records\Resources\AutoAssignmentResource;
use App\Support\AutoAssignmentFact;
use App\Support\AutoAssignmentInput;
use App\Support\AutoAssignmentKey;
use App\Support\BoundedReadBuilder;
use App\Support\Data\CandidatesReference;
use App\Support\Eloquent\HasActorColumns;
use App\Support\Eloquent\JournalModel;
use App\Support\IdListPage;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;
use Spatie\LaravelData\Exceptions\CannotCreateData;

/**
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $assignable_type
 * @property bool $enabled
 * @property CandidatesReference $pool
 * @property int $size
 * @property int $configuration_revision
 * @property CarbonImmutable|null $last_served_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('auto_assignments')]
final class AutoAssignment extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use HasActorColumns;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'pool' => CandidatesReference::class,
            'size' => 'integer',
            'configuration_revision' => 'integer',
            'last_served_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Enables the actor's first auto-assignment of the type at revision 1 with one insert that does nothing when a row
     * is already there, so the unique key decides between two writers; answers the row, locked.
     */
    public static function create(AutoAssignmentInput $input): self
    {
        $record = new self();
        $record->prepare($input);

        $record->insertIfAbsent();

        return self::query()->forKey($input->key)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Mutations ]----------

    /**
     * Sets whether it is on, its candidates and its size, and moves to the next revision only when one of them changed;
     * answers whether anything changed.
     */
    public function configure(bool $isEnabled, CandidatesReference $candidates, int $size): bool
    {
        if ($this->enabled === $isEnabled && $this->pool->isSameAs($candidates) && $this->size === $size) {
            return false;
        }

        $this->enabled = $isEnabled;
        $this->pool = $candidates;
        $this->size = $size;
        $this->configuration_revision++;
        $this->saveAndAssert();
        $this->raise(new AutoAssignmentConfigured($this->id, $isEnabled, $size));

        return true;
    }

    /**
     * The assignment last served work at the time given.
     */
    public function markServedAt(CarbonImmutable $time): void
    {
        self::query()->whereKey($this->id)->update(['last_served_at' => $time]);
    }

    // ----------[ Predicates ]----------

    public function isAtRevision(int $expected): bool
    {
        return $this->configuration_revision === $expected;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AutoAssignmentResource
    {
        return AutoAssignmentResource::from($this);
    }

    /**
     * @throws CannotCreateData
     * @throws AssignmentTypeUnavailable
     */
    public function toFact(): AutoAssignmentFact
    {
        return new AutoAssignmentFact(
            $this->id,
            new AutoAssignmentKey($this->actor(), $this->assignable_type),
            $this->enabled,
            $this->pool,
            $this->size,
            $this->configuration_revision,
            $this->last_served_at,
        );
    }

    // ----------[ Internals ]----------

    /**
     * @param  BoundedReadBuilder<self>  $query
     * @return CursorPage<AutoAssignmentFact>
     */
    private static function pageOf(BoundedReadBuilder $query, IdListPage $page): CursorPage
    {
        $records = $query
            ->pageAfter($page->afterId)
            ->limit($page->limit + 1)
            ->get();

        $shown = $records->take($page->limit);
        $facts = array_values($shown->map(fn (self $record) => $record->toFact())->all());
        $hasMore = $records->count() > $page->limit;

        return new CursorPage($facts, $hasMore ? $shown->last()?->id : null);
    }

    private function prepare(AutoAssignmentInput $input): void
    {
        $key = $input->key;

        $this->actor_type = $key->actor->type;
        $this->actor_id = $key->actor->id;
        $this->assignable_type = $key->assignableType;
        $this->enabled = true;
        $this->pool = $input->candidates;
        $this->size = $input->size;
        $this->configuration_revision = 1;
    }

    // ----------[ Queries ]----------

    /**
     * The actor's auto-assignment of the type, its row locked for update; none when it was never enabled.
     *
     * @return Option<self>
     */
    public static function findLockedFor(AutoAssignmentKey $key): Option
    {
        $autoAssignment = self::query()->forKey($key)->lockForUpdate()->first();

        return Option::fromValue($autoAssignment);
    }

    /**
     * One page of the auto-assignments that are on, by id, for the engine to consider.
     *
     * @return CursorPage<AutoAssignmentFact>
     */
    public static function resolveEnabledPage(IdListPage $page): CursorPage
    {
        return self::pageOf(self::query()->enabled(), $page);
    }

    /**
     * One page of the actor's auto-assignments, on or off, by id.
     *
     * @return CursorPage<AutoAssignmentFact>
     */
    public static function resolvePageFor(ActorReference $actor, IdListPage $page): CursorPage
    {
        return self::pageOf(self::query()->ofActor($actor), $page);
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forKey(Builder $query, AutoAssignmentKey $key): void
    {
        $query->ofActor($key->actor)->where('assignable_type', $key->assignableType);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActor(Builder $query, ActorReference $actor): void
    {
        $query->where('actor_type', $actor->type)->where('actor_id', $actor->id);
    }

    /**
     * The rows after the id, in id order; all of them, in id order, with none.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pageAfter(Builder $query, string|null $afterId): void
    {
        $query->when($afterId !== null, fn (Builder $after) => $after->where('id', '>', $afterId))->orderBy('id');
    }

    /**
     * The enabled auto-assignments.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function enabled(Builder $query): void
    {
        $query->where('enabled', true);
    }
}
