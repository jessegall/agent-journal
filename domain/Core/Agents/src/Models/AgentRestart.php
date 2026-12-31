<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Domains\DomainModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Data\DroppedOutData;
use Domain\Core\Agents\Data\NextLookData;
use Domain\Core\Agents\Resources\AgentRestartResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * An agent that dropped out in the middle of work and has not come back: due for a try, being tried, or given up.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $run_id
 * @property list<string> $records
 * @property int $tries
 * @property ClearableOption<string> $due_at
 * @property ClearableOption<string> $given_up_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> due()
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('agent_restarts')]
final class AgentRestart extends DomainModel
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'records' => '[]',
        'tries' => 0,
    ];

    /**
     * @column records list<string>
     * @column due_at \App\Engine\Options\ClearableOption<string>
     * @column given_up_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'records' => 'array',
            'tries' => 'integer',
            'due_at' => ClearableOption::class,
            'given_up_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The restart of the actor, a new one when it has not dropped out since it last ended a turn well.
     */
    public static function ofDroppedOut(string $actorId): self
    {
        foreach (self::query()->forActorId($actorId)->option() as $restart) {
            return $restart;
        }

        $restart = new self();

        $restart->actor_id = $actorId;

        return $restart;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the turn that broke off, with when it is tried again or was given up.
     */
    public function dropOut(DroppedOutData $data): void
    {
        $this->fillFromData($data);

        $this->save();
    }

    /**
     * Takes the try that is due, in one write; false when there is none, or another took it.
     */
    public function claimDue(): bool
    {
        $claimed = self::query()->whereKey($this->id)->due()->update(['due_at' => null]);

        $this->refresh();

        return $claimed === 1;
    }

    /**
     * Counts the try that starts now, and keeps when it is looked at again in case no program comes of it.
     */
    public function startTry(NextLookData $data): void
    {
        $this->fillFromData($data);

        $this->tries++;

        $this->save();
    }

    /**
     * Keeps when it is looked at again, as nothing can start it now.
     */
    public function postpone(NextLookData $data): void
    {
        $this->fillFromData($data);

        $this->save();
    }

    /**
     * Gives the agent up, as no program came of the last try.
     */
    public function giveUp(): void
    {
        $this->given_up_at = new Some(now()->toIso8601String());

        $this->save();
    }

    /**
     * Forgets the tries made, so it is tried again from the first one, now.
     */
    public function tryAgain(): void
    {
        $this->tries = 0;

        $this->given_up_at->clear();

        $this->due_at = new Some(now()->toIso8601String());

        $this->save();
    }

    // ----------[ Getters ]----------

    /**
     * The work it dropped out of.
     *
     * @return list<RecordReference>
     */
    public function workRecords(): array
    {
        return array_map(RecordReference::fromText(...), $this->records);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): AgentRestartResource
    {
        return AgentRestartResource::from(['id' => $this->id]);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the one of the actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActorId(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Keeps those of the actors.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $actorIds
     */
    #[Scope]
    protected function forActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }

    /**
     * Keeps those that are not given up: a try of theirs waits or runs.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereNull('given_up_at');
    }

    /**
     * Keeps those whose try is due, the longest waiting first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function due(Builder $query): void
    {
        $query->where('due_at', '<=', now())->orderBy('due_at');
    }
}
