<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\RootModel;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Dto\PinDestination;
use Domain\Chat\Dto\PinSpace;
use Domain\Chat\Events\ChatPinCreated;
use Domain\Chat\Events\ChatPinDeleted;
use Domain\Chat\Events\ChatPinOpened;
use Domain\Chat\Events\ChatPinUpdated;
use Domain\Chat\Exceptions\ChatPinRefused;
use Domain\Chat\Models\Concerns\Api\ChatPinRelationApi;
use Domain\Chat\Resources\ChatPinResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * Something ready, pinned at the top of a chat with a few words that open it: a root of the Chat domain beside the marks
 * and the docked cards.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property string $text
 * @property string $destination
 * @property Carbon $pinned_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox $inbox
 * @property-read Collection<int, ChatPinOpening> $openings
 * @property-read int|null $openings_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> lastPinnedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> opening(string $inboxId, string $destination)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_pins')]
#[WithoutPolicy('The model refuses an agent a pin of another one.')]
final class ChatPin extends RootModel
{
    use BelongsToOneActor;
    use ChatPinRelationApi;

    /**
     * The most pins the agents of a chat have there together.
     */
    public const int AGENT_PIN_LIMIT = 6;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['pinned_at' => 'datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * Pins it at the top of the inbox for the actor, when it opens from there and there is room.
     */
    public static function create(
        Actor $actor,
        InboxContract $inbox,
        PinSpace $space,
        CreateChatPinData $data,
    ): self {
        $pin = new self();

        $pin->setInbox($inbox);

        $pin->pinFor($actor, $space, $data);

        $pin->raise(new ChatPinCreated($pin->inbox_id, $pin->id));

        return $pin;
    }

    // ----------[ Mutations ]----------

    /**
     * Puts the pin first again, now of the actor and with the new words; an agent does so only with a pin of its own.
     */
    public function pinAgain(Actor $actor, PinSpace $space, CreateChatPinData $data): void
    {
        $this->assertChangeableBy($actor);

        $this->pinFor($actor, $space, $data);

        $this->raise(new ChatPinUpdated($this->inbox_id, $this->id));
    }

    /**
     * Records that the actor opened the pin of the inbox; one it already opened since it was pinned stays as it is.
     */
    public function openFor(InboxContract $inbox, Actor $actor): void
    {
        $this->assertIn($inbox);

        if (! $this->isNewFor($actor)) {
            return;
        }

        $opening = $this->openings()->forActor($actor)->option();

        if ($opening->isDefined()) {
            $opening->get()->openAgain();
        } else {
            $this->createOpening($actor);
        }

        $this->raise(new ChatPinOpened($this->inbox_id, $this->id));
    }

    /**
     * Closes the pin of the inbox, for everyone in it; an agent closes only a pin of its own.
     */
    public function deleteFrom(InboxContract $inbox, Actor $actor): void
    {
        $this->assertIn($inbox);

        $this->assertChangeableBy($actor);

        $this->delete();

        $this->raise(new ChatPinDeleted($this->inbox_id, $this->id));
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the pin.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * When each actor last opened the pin.
     *
     * @return HasMany<ChatPinOpening, $this>
     */
    public function openings(): HasMany
    {
        return $this->hasMany(ChatPinOpening::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor did not open the pin since it was pinned; never for who pinned it.
     */
    public function isNewFor(Actor $actor): bool
    {
        $isOpened = $this->openings->contains(fn (
            ChatPinOpening $opening,
        ): bool => $opening->actor_id === $actor->actorId()
            && $opening->opened_at->gte($this->pinned_at));

        return ! $isOpened && $this->actor_id !== $actor->actorId();
    }

    // ----------[ Getters ]----------

    /**
     * What the pin opens.
     */
    public function opened(): PinDestination
    {
        return new PinDestination($this->destination);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatPinResource
    {
        return ChatPinResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Fails for a pin of another chat.
     */
    private function assertIn(InboxContract $inbox): void
    {
        if ($this->inbox_id !== $inbox->id) {
            throw ChatPinRefused::wrongChat();
        }
    }

    /**
     * Fails for who is no user and did not pin it.
     */
    private function assertChangeableBy(Actor $actor): void
    {
        if ($this->actor_id !== $actor->actorId() && ! new UserActorType()->includes($actor)) {
            throw ChatPinRefused::ofAnother();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Gives the pin its words from the actor and puts it first; refused when it does not open from the chat or there is
     * no room.
     */
    private function pinFor(Actor $actor, PinSpace $space, CreateChatPinData $data): void
    {
        $space->assertAvailable();

        $this->setActor($actor);

        $this->fillFromData($data);

        $this->pinned_at = now();

        $this->save();
    }

    // ----------[ Scopes ]----------

    /**
     * The pins of one inbox.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * The pin of the inbox that opens this.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     * @param  string  $destination
     */
    #[Scope]
    protected function opening(Builder $query, string $inboxId, string $destination): void
    {
        $query->inInbox($inboxId)->where('destination', $destination);
    }

    /**
     * The pins with the one pinned last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastPinnedFirst(Builder $query): void
    {
        $query->latest('pinned_at')->latest('id');
    }
}
