<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Resources\ChatRepositoryResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

/**
 * A repository on the list of a chat, or every repository of one owner when it has no name.
 */
#[Table('chat_repositories')]
final class ChatRepository extends RootModel
{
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
            $repository = self::make($inboxId, $actorId, $address->host, $address->owner);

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
        $repository = self::make($inboxId, $actorId, mb_strtolower($host), mb_strtolower($owner));

        $listed = self::query()->forChat($inboxId)->ofWholeOwner($repository->host, $repository->owner)->option();

        return $listed->getOrCall(static function () use ($repository): self {
            $repository->save();

            return $repository;
        });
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
    private static function make(string $inboxId, string $actorId, string $host, string $owner): self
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
    protected function ofWholeOwner(Builder $query, string $host, string $owner): void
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
