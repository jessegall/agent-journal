<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Chat\Models\Concerns\Api\ChatPinOpeningRelationApi;
use Domain\Chat\Resources\ChatPinOpeningResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * When an actor last opened a pin at the top of a chat, so the pin stands out until then.
 *
 * @property string $id
 * @property string $chat_pin_id
 * @property string $actor_id
 * @property Carbon $opened_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ChatPin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_pin_openings')]
final class ChatPinOpening extends ChildModel
{
    use BelongsToOneActor;
    use ChatPinOpeningRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['opened_at' => 'datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its pin, when the actor opens it for the first time.
     */
    public static function create(ChatPin $pin, Actor $actor): self
    {
        $opening = new self();

        $opening->setActor($actor);
        $opening->setChatPin($pin);

        $opening->openAgain();

        return $opening;
    }

    // ----------[ Mutations ]----------

    /**
     * Records that the actor opened the pin now.
     */
    public function openAgain(): void
    {
        $this->opened_at = now();

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ChatPin, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(ChatPin::class, 'chat_pin_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatPinOpeningResource
    {
        return ChatPinOpeningResource::from($this);
    }
}
