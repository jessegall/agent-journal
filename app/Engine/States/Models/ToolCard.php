<?php

declare(strict_types=1);

namespace App\Engine\States\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Data\ToolCardData;
use App\Engine\States\Resources\ToolCardResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * What the states of an actor say about its next tool, kept for the run it has open. A stale one was written before a
 * change of something a state reads elsewhere, and is not used until it is written again.
 *
 * @property string $id
 * @property string $actor_id
 * @property ToolCardData $card
 * @property bool $is_stale
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $source_digest
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notStale()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> stale()
 *
 * @mixin \Eloquent
 */
#[Table('tool_cards')]
final class ToolCard extends RootModel
{
    use BelongsToOneActor;

    /**
     * @column card \App\Engine\States\Data\ToolCardData
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'card' => ToolCardData::class,
            'is_stale' => 'boolean',
            'source_digest' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The first card of the actor, for the run it has open.
     *
     * @param  Actor  $actor
     * @param  ToolCardData  $card
     * @param  Option<string>  $digest  of what it was written from
     * @return self
     */
    public static function create(Actor $actor, ToolCardData $card, Option $digest = new None()): self
    {
        $created = new self();

        $created->setActor($actor);

        $created->rewrite($card, $digest);

        return $created;
    }

    // ----------[ Mutations ]----------

    /**
     * Writes what holds now in place of what the card held, with what it was written from.
     *
     * @param  ToolCardData  $card
     * @param  Option<string>  $digest
     */
    public function rewrite(ToolCardData $card, Option $digest = new None()): void
    {
        if (! $this->exists) {
            $this->card = $card;
            $this->is_stale = false;
            $this->source_digest = $digest;

            $this->save();

            return;
        }

        $written = [
            'card' => $card->toJson(),
            'is_stale' => false,
            'source_digest' => $digest->getOrElse(null),
        ];

        // Written as text: saving the model would make both cards anew to compare them once more.
        self::query()->whereKey($this->id)->update($written);

        $this->setRawAttributes([...$this->getAttributes(), ...$written], sync: true);
    }

    /**
     * Marks the card of the actor as stale, or every card without one, so none is used until it is written again.
     *
     * @param  Option<string>  $actorId
     * @return int how many cards wait to be written again; for one actor 0 when it has none
     */
    public static function markStale(Option $actorId = new None()): int
    {
        foreach ($actorId as $id) {
            return self::query()->forActorId($id)->update(['is_stale' => true]);
        }

        return self::query()->notStale()->update(['is_stale' => true]);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the card still holds and was written from the same run and states.
     */
    public function isWrittenFrom(string $digest): bool
    {
        return ! $this->is_stale && $this->source_digest->select($digest)->isDefined();
    }

    /**
     * Whether the card is of the run and still holds.
     */
    public function holdsFor(string $runId): bool
    {
        return ! $this->is_stale && $this->card->runId === $runId;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolCardResource
    {
        return ToolCardResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the cards to that of the actor with the id.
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
     * Limits the cards to those that wait to be written again.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stale(Builder $query): void
    {
        $query->where('is_stale', true);
    }

    /**
     * Limits the cards to those that still hold.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notStale(Builder $query): void
    {
        $query->where('is_stale', false);
    }
}
