<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Dto\RepositoryAddress;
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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> covering(\Domain\Integrations\Dto\RepositoryAddress $address)
 * @method static \App\Engine\Domains\ModelQuery<static> forChat(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> named(\Domain\Integrations\Dto\RepositoryAddress $address)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> forWholeOwner(string $host, string $owner)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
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
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Puts the repository on the list of the chat, for a project or by itself; the one that is there already stays.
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

        return $listed->getOrCall(static function () use ($inboxId, $actorId, $address, $projectId): self {
            $repository = self::lineFor($inboxId, $actorId, $address->host, $address->owner);

            $repository->name = $address->name;
            $repository->project_id = $projectId;

            $repository->save();

            return $repository;
        });
    }

    /**
     * Puts every repository of the owner on the list of the chat, also those made later.
     */
    public static function createForOwner(string $inboxId, string $actorId, string $host, string $owner): self
    {
        $repository = self::lineFor($inboxId, $actorId, mb_strtolower($host), mb_strtolower($owner));

        $listed = self::query()->forChat($inboxId)->forWholeOwner($repository->host, $repository->owner)->option();

        return $listed->getOrCall(static function () use ($repository): self {
            $repository->save();

            return $repository;
        });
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

    // ----------[ Getters ]----------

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
     * Keeps the list of the chat.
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
