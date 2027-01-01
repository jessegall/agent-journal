<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Actors\Concerns\ActsAsActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use Domain\JournalLinks\Dto\NewRemoteMember;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Events\RemoteMemberLeft;
use Domain\JournalLinks\Events\RemoteMemberUpdated;
use Domain\JournalLinks\Models\Concerns\Api\RemoteMemberRelationApi;
use Domain\JournalLinks\Resources\RemoteMemberResource;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * Someone of another journal who takes part in one chat here: an actor of its own, and never a user or an agent.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $journal_link_id
 * @property string $remote_id
 * @property string $name
 * @property RemoteMemberType $type
 * @property ClearableOption<string> $left_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Engine\Actors\Models\Actor $actor
 * @property-read JournalLink $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> peopleOldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withRemoteId(string $remoteId)
 *
 * @mixin \Eloquent
 */
#[Table('remote_members')]
final class RemoteMember extends ChildModel implements Actor
{
    use ActsAsActor;
    use RemoteMemberRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => RemoteMemberType::class,
            'left_at' => ClearableOption::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected static function booted(): void
    {
        self::created(self::forgetLinkedJournals(...));
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its link, with an actor of its own.
     */
    public static function create(JournalLink $link, NewRemoteMember $given): self
    {
        $member = new self();

        $member->setJournalLink($link);

        $member->fillFromData($given);

        $member->save();

        return $member;
    }

    // ----------[ Mutations ]----------

    /**
     * Follows what their own journal says about the member now, who takes part again when they had left.
     */
    public function follow(NewRemoteMember $now): void
    {
        $this->fillFromData($now);

        $this->left_at = None::create();

        if ($this->isClean()) {
            return;
        }

        $this->save();

        $this->raise(new RemoteMemberUpdated($this->journal_link_id, $this->root->actor_id, $this->root->chatId()));
    }

    /**
     * Keeps that the member no longer takes part. Who they were stays, with what they wrote.
     */
    public function leave(): void
    {
        $this->left_at = now();

        $this->save();

        $this->raise(new RemoteMemberLeft($this->journal_link_id, $this->root->actor_id, $this->root->chatId()));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<JournalLink, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(JournalLink::class, 'journal_link_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the member is in the chat over there now.
     */
    public function isMember(): bool
    {
        return $this->left_at->isEmpty();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RemoteMemberResource
    {
        return RemoteMemberResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Has the journal look again whether anybody of a linked journal ever took part.
     */
    private static function forgetLinkedJournals(self $member): void
    {
        $member->getConnection()->afterCommit(app(LinkedJournalsCache::class)->forget(...));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the members who are one of the actors.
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
     * Limits the query to the member with the id in the other journal.
     *
     * @param  Builder<self>  $query
     * @param  string  $remoteId
     */
    #[Scope]
    protected function withRemoteId(Builder $query, string $remoteId): void
    {
        $query->where('remote_id', $remoteId);
    }

    /**
     * Limits the query to the members who are people, who was first in first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function peopleOldestFirst(Builder $query): void
    {
        $query->where('type', RemoteMemberType::User)->oldest('id');
    }
}
