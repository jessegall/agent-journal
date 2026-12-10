<?php

declare(strict_types=1);

namespace Domain\Inboxes\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\Data\UpdateInboxData;
use Domain\Inboxes\Events\InboxCreated;
use Domain\Inboxes\Events\InboxDeleted;
use Domain\Inboxes\Events\InboxMemberAdded;
use Domain\Inboxes\Events\InboxMemberRemoved;
use Domain\Inboxes\Events\InboxUpdated;
use Domain\Inboxes\Exceptions\InboxRefused;
use Domain\Inboxes\Resources\InboxResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A place its members write messages in: the root of the Inboxes domain.
 *
 * @property string $id
 * @property string $label
 */
#[Table('inboxes')]
final class Inbox extends RootModel
{
    // ----------[ Constructors ]----------

    /**
     * A new inbox with no members yet.
     */
    public static function create(CreateInboxData $data): self
    {
        $inbox = new self();
        $inbox->label = $data->label;
        $inbox->save();
        $inbox->raise(new InboxCreated($inbox->id));

        return $inbox;
    }

    // ----------[ Mutations ]----------

    public function updateWith(UpdateInboxData $data): void
    {
        $this->label = $data->label;
        $this->save();
        $this->raise(new InboxUpdated($this->id));
    }

    /**
     * Removes the inbox; its members, messages, readers and uploads go with it through their cascading keys.
     */
    public function delete(): bool
    {
        $id = $this->id;
        $deleted = (bool) parent::delete();
        $this->raise(new InboxDeleted($id));

        return $deleted;
    }

    public function addMember(Actor $actor): void
    {
        $this->assertNotMember($actor);
        InboxMember::create($this, $actor);
        $this->raise(new InboxMemberAdded($this->id, $actor->getKey()));
    }

    public function removeMember(Actor $actor): void
    {
        $this->assertMember($actor);
        $this->members()->ofActor($actor)->delete();
        $this->raise(new InboxMemberRemoved($this->id, $actor->getKey()));
    }

    // ----------[ Predicates ]----------

    public function hasMember(Actor $actor): bool
    {
        return $this->members()->ofActor($actor)->exists();
    }

    // ----------[ Getters ]----------

    public function asResource(): InboxResource
    {
        return InboxResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<InboxMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(InboxMember::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return HasMany<Upload, $this>
     */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    // ----------[ Asserts ]----------

    public function assertMember(Actor $actor): void
    {
        if (! $this->hasMember($actor)) {
            throw InboxRefused::notMember($this->id, $actor->getKey());
        }
    }

    private function assertNotMember(Actor $actor): void
    {
        if ($this->hasMember($actor)) {
            throw InboxRefused::alreadyMember($this->id, $actor->getKey());
        }
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withMember(Builder $query, Actor $actor): void
    {
        $query->whereHas('members', static fn (Builder $members) => $members->where('actor_id', $actor->getKey()));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $words): void
    {
        $query->whereLike('label', '%'.$words.'%');
    }
}
