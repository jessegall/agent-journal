<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Sessions\Events\WorkScopeClosed;
use App\Engine\Sessions\Resources\WorkScopeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * One period of an actor's work on a record, from what it was asked until the result: the runs it takes belong to it,
 * and what they started never passes to the next period. An actor has one open at a time on each record.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $subject
 * @property ClearableOption<string> $closed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> openOn(string $subject)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('work_scopes')]
final class WorkScope extends RootModel
{
    use BelongsToOneActor;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['closed_at' => ClearableOption::class];
    }

    // ----------[ Constructors ]----------

    /**
     * The period the actor works in on the record now: the open one, or else a new one. Of two
     * commands that open one at once, the second is done again and finds the first.
     */
    public static function openFor(Actor $actor, string $subject): self
    {
        return self::query()->forActor($actor)->openOn($subject)->option()->getOrCall(
            static fn (): self => self::create($actor, $subject),
        );
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the period; one that ended before stays as it is.
     */
    public function close(): void
    {
        if ($this->closed_at->isDefined()) {
            return;
        }

        $this->closed_at = now();

        $this->save();

        $this->raise(new WorkScopeClosed($this->id, $this->actor_id, $this->subject));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): WorkScopeResource
    {
        return WorkScopeResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * A new period of the actor's work on the record.
     */
    private static function create(Actor $actor, string $subject): self
    {
        $scope = new self();

        $scope->setActor($actor);

        $scope->subject = $subject;

        $scope->save();

        return $scope;
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the open period of work on the record.
     *
     * @param  Builder<self>  $query
     * @param  string  $subject
     */
    #[Scope]
    protected function openOn(Builder $query, string $subject): void
    {
        $query->where('subject', $subject)->whereNull('closed_at');
    }
}
