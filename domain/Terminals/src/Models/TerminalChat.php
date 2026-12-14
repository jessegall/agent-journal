<?php

declare(strict_types=1);

namespace Domain\Terminals\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use Domain\Projects\Models\Project;
use Domain\Terminals\Data\CreateTerminalChatData;
use Domain\Terminals\Events\TerminalChatCreated;
use Domain\Terminals\Resources\TerminalChatResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A chat started in a linked folder on a user's machine: the agent in it, the inbox the owner and the agent talk in,
 * the project and the run its program reports to.
 *
 * @property string $id
 * @property string $owner_id
 * @property string $agent_actor_id
 * @property string $inbox_id
 * @property string $project_id
 * @property string $driver_run_id
 * @property string $start_code
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofAgent(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withStartCode(string $startCode)
 *
 * @mixin \Eloquent
 */
#[Table('terminal_chats')]
final class TerminalChat extends RootModel
{

    // ----------[ Constructors ]----------

    /**
     * A new chat of the owner with the agent in the project, in the inbox and reporting to the run.
     */
    public static function create(
        Actor $owner,
        Project $project,
        RecordReference $agent,
        RecordReference $inbox,
        RecordReference $run,
        CreateTerminalChatData $data,
    ): self {
        $chat = new self();

        $chat->fillFromData($data);

        $chat->owner_id = $owner->getKey();
        $chat->project_id = $project->id;
        $chat->agent_actor_id = $agent->id;
        $chat->inbox_id = $inbox->id;
        $chat->driver_run_id = $run->id;

        $chat->save();

        $chat->raise(new TerminalChatCreated($chat->id, $agent->id, $inbox->id, $project->id));

        return $chat;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): TerminalChatResource
    {
        return TerminalChatResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the chats to the one of the agent.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @return void
     */
    #[Scope]
    protected function ofAgent(Builder $query, string $actorId): void
    {
        $query->where('agent_actor_id', $actorId);
    }

    /**
     * Limits the chats to the one of the start code.
     *
     * @param  Builder<self>  $query
     * @param  string  $startCode
     * @return void
     */
    #[Scope]
    protected function withStartCode(Builder $query, string $startCode): void
    {
        $query->where('start_code', $startCode);
    }
}
