<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\Concerns\Api\ChatProjectRelationApi;
use Domain\Integrations\Resources\ChatProjectResource;
use Domain\Projects\Models\Project;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A project a user gave to a chat.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $project_id
 * @property string $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Inbox $inbox
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forChat(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_projects')]
final class ChatProject extends RootModel
{
    use ChatProjectRelationApi;
    // ----------[ Constructors ]----------

    /**
     * Keeps that the user gave the project to the chat; one that was given before stays as it is.
     */
    public static function create(string $inboxId, string $projectId, string $actorId): self
    {
        return self::query()->forChat($inboxId)->forProject($projectId)->option()
            ->getOrCall(static function () use ($inboxId, $projectId, $actorId): self {
                $given = new self();

                $given->inbox_id = $inboxId;
                $given->project_id = $projectId;
                $given->actor_id = $actorId;

                $given->save();

                return $given;
            });
    }

    // ----------[ Mutations ]----------

    /**
     * Puts the repository of the project on the list of the chat.
     */
    public function listRepository(string $address): void
    {
        foreach (RepositoryAddress::read($address) as $repository) {
            ChatRepository::create($this->inbox_id, $this->actor_id, $repository, new Some($this->project_id));
        }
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
     * The project that was given.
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
    public function asResource(): ChatProjectResource
    {
        return ChatProjectResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the projects of the chat.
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
     * Keeps the chats the project was given to.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }
}
