<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Http\Enums\CardPlace;
use Domain\Chat\Events\ChatCardPlaced;
use Domain\Chat\Resources\ChatCardPlacementResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * Where a user opens a floating card of the chat; there is none for a card that opens under its button.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $card_key
 * @property CardPlace $place
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofCard(string $cardKey)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_card_placements')]
final class ChatCardPlacement extends RootModel
{
    use BelongsToOneActor;

    /**
     * Whether changes to this row need timestamps.
     */
    public $timestamps = false;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['place' => 'button'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['place' => CardPlace::class];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's placement of the card, unsaved while it opens under its button.
     */
    public static function forCard(string $cardKey, Actor $actor): self
    {
        foreach (self::query()->forActor($actor)->ofCard($cardKey)->option() as $placement) {
            return $placement;
        }

        $placement = new self();

        $placement->card_key = $cardKey;

        $placement->setActor($actor);

        return $placement;
    }

    // ----------[ Mutations ]----------

    /**
     * Opens the card at the place from now on. Back under its button, the row goes.
     */
    public function moveTo(CardPlace $place): void
    {
        if ($this->place->is($place)) {
            return;
        }

        $this->place = $place;

        if ($place->is(CardPlace::Button)) {
            $this->delete();
        } else {
            $this->save();
        }

        $this->raise(new ChatCardPlaced($this->actor_id, $this->card_key, $place));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatCardPlacementResource
    {
        return ChatCardPlacementResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the placements of one card.
     *
     * @param  Builder<self>  $query
     * @param  string  $cardKey
     */
    #[Scope]
    protected function ofCard(Builder $query, string $cardKey): void
    {
        $query->where('card_key', $cardKey);
    }
}
