<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Events\ChatRepositoryUpdated;
use Domain\Integrations\Models\Concerns\Api\ChatRepositoryRelationApi;
use Domain\Integrations\Resources\ChatRepositoryResource;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A repository on the list of a chat, or every repository of one owner when it has no name.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $host
 * @property string $owner
 * @property ClearableOption<string> $name
 * @property ClearableOption<string> $project_id
 * @property string $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $removed_at
 * @property ClearableOption<string> $removed_by_actor_id
 * @property-read Inbox $inbox
 * @property-read Project|null $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> addedBy(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> addedByOthers(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> covering(\App\Engine\Git\RepositoryAddress $address)
 * @method static \App\Engine\Domains\ModelQuery<static> forChat(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forWholeOwner(string $host, string $owner)
 * @method static \App\Engine\Domains\ModelQuery<static> listedIn(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> listedInAny(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> named(\App\Engine\Git\RepositoryAddress $address)
 * @method static \App\Engine\Domains\ModelQuery<static> namedLike(\App\Engine\Git\RepositoryAddress $address)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onServer(string $host)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> removedIn(string $inboxId)
 *
 * @mixin \Eloquent
 */
#[Table('chat_repositories')]
final class ChatRepository extends RootModel
{
    use ChatRepositoryRelationApi;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'name' => ClearableOption::class,
            'project_id' => ClearableOption::class,
            'removed_at' => ClearableOption::class,
            'removed_by_actor_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Puts the repository on the list of the chat, for a project or by itself; the one that is there already stays, and
     * one that was taken off comes back as it was.
     *
     * @param  string  $inboxId
     * @param  string  $actorId  the user who adds it
     * @param  RepositoryAddress  $address
     * @param  Option<string>  $projectId
     * @return self
     */
    public static function create(
        string $inboxId,
        string $actorId,
        RepositoryAddress $address,
        Option $projectId = new None(),
    ): self {
        $listed = self::query()->forChat($inboxId)->named($address)->option();

        return $listed->map(self::listedAgain(...))->getOrCall(static function () use ($inboxId, $actorId, $address, $projectId): self {
            $repository = self::lineFor($inboxId, $actorId, $address->host, $address->owner);

            $repository->name = $address->name;
            $repository->project_id = $projectId;

            $repository->save();

            $repository->raise(new ChatRepositoryUpdated($repository->id, $repository->inbox_id));

            return $repository;
        });
    }

    /**
     * Puts every repository of the owner on the list of the chat, also those made later.
     */
    public static function createForOwner(string $inboxId, string $actorId, string $host, string $owner): self
    {
        $address = RepositoryAddress::anyOf($host, $owner);
        $repository = self::lineFor($inboxId, $actorId, $address->host, $address->owner);

        $listed = self::query()->forChat($inboxId)->forWholeOwner($repository->host, $repository->owner)->option();

        return $listed->map(self::listedAgain(...))->getOrCall(static function () use ($repository): self {
            $repository->save();

            $repository->raise(new ChatRepositoryUpdated($repository->id, $repository->inbox_id));

            return $repository;
        });
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the repository off the list; the line stays, so it can be put back.
     */
    public function remove(Actor $actor): void
    {
        $this->removed_at = now();
        $this->removed_by_actor_id = $actor->actorId();

        $this->save();

        $this->raise(new ChatRepositoryUpdated($this->id, $this->inbox_id));
    }

    /**
     * Puts the repository back on the list as it was.
     */
    public function restore(): void
    {
        $this->removed_at->clear();
        $this->removed_by_actor_id->clear();

        $this->save();

        $this->raise(new ChatRepositoryUpdated($this->id, $this->inbox_id));
    }

    // ----------[ Relations ]----------

    /**
     * The inbox of the chat.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function inbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    /**
     * The project the repository is on the list for.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the line is the repository itself.
     */
    public function isFor(RepositoryAddress $address): bool
    {
        return $this->host === $address->host
            && $this->owner === $address->owner
            && $this->name->select($address->name)->isDefined();
    }

    /**
     * Whether the line stands for every repository of the owner at the server.
     */
    public function isForAllOf(string $host, string $owner): bool
    {
        return $this->name->isEmpty()
            && $this->host === $host
            && $this->owner === RepositoryAddress::anyOf($host, $owner)->owner;
    }

    // ----------[ Getters ]----------

    /**
     * The address of the repository; none for a line that stands for a whole owner.
     *
     * @return Option<RepositoryAddress>
     */
    public function address(): Option
    {
        return Option::fromOption($this->name)
            ->flatMap(fn (string $name): Option => RepositoryAddress::on($this->host, "{$this->owner}/{$name}"));
    }

    /**
     * The owner as a user reads it: alone at GitHub, and with its server elsewhere.
     */
    public function ownerName(): string
    {
        return RepositoryAddress::anyOf($this->host, $this->owner)->ownerName();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatRepositoryResource
    {
        return ChatRepositoryResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * The line, back on the list when it was taken off.
     */
    private static function listedAgain(self $line): self
    {
        if ($line->removed_at->isDefined()) {
            $line->restore();
        }

        return $line;
    }

    /**
     * A line of the list that is not saved yet.
     */
    private static function lineFor(string $inboxId, string $actorId, string $host, string $owner): self
    {
        $repository = new self();

        $repository->inbox_id = $inboxId;
        $repository->actor_id = $actorId;
        $repository->host = $host;
        $repository->owner = $owner;

        return $repository;
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the lines of the chat, also those that were taken off its list.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function forChat(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }

    /**
     * Keeps what is on the list of the chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function listedIn(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId)->whereNull('removed_at');
    }

    /**
     * Keeps what is on the lists of the chats.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function listedInAny(Builder $query, array $inboxIds): void
    {
        $query->whereIn('inbox_id', $inboxIds)->whereNull('removed_at');
    }

    /**
     * Keeps what was taken off the list of the chat.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function removedIn(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId)->whereNotNull('removed_at');
    }

    /**
     * Keeps what the user put there.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function addedBy(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Keeps what somebody else put there.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function addedByOthers(Builder $query, string $actorId): void
    {
        $query->where('actor_id', '!=', $actorId);
    }

    /**
     * Keeps the lines with the repository itself.
     *
     * @param  Builder<self>  $query
     * @param  RepositoryAddress  $address
     */
    #[Scope]
    protected function named(Builder $query, RepositoryAddress $address): void
    {
        $query->where('host', $address->host)->where('owner', $address->owner)->where('name', $address->name);
    }

    /**
     * Keeps the lines with the repository, however its capitals are written.
     *
     * @param  Builder<self>  $query
     * @param  RepositoryAddress  $address
     */
    #[Scope]
    protected function namedLike(Builder $query, RepositoryAddress $address): void
    {
        $query->where('host', $address->host)
            ->whereRaw("lower(owner || '/' || name) = ?", [mb_strtolower($address->fullName())]);
    }

    /**
     * Keeps what is on the server.
     *
     * @param  Builder<self>  $query
     * @param  string  $host
     */
    #[Scope]
    protected function onServer(Builder $query, string $host): void
    {
        $query->where('host', $host);
    }

    /**
     * Keeps the lines that stand for every repository of the owner.
     *
     * @param  Builder<self>  $query
     * @param  string  $host
     * @param  string  $owner
     */
    #[Scope]
    protected function forWholeOwner(Builder $query, string $host, string $owner): void
    {
        $query->where('host', $host)->where('owner', $owner)->whereNull('name');
    }

    /**
     * Keeps the lines the repository falls under: its own, and that of its whole owner.
     *
     * @param  Builder<self>  $query
     * @param  RepositoryAddress  $address
     */
    #[Scope]
    protected function covering(Builder $query, RepositoryAddress $address): void
    {
        $query->where('host', $address->host)
            ->where('owner', $address->owner)
            ->where(static fn (Builder $names) => $names->whereNull('name')->orWhere('name', $address->name));
    }
}
