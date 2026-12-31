<?php

declare(strict_types=1);

namespace Domain\Code\Models;

use App\Authorization\WithoutPolicy;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Code\Events\CodeChatChosen;
use Domain\Code\Resources\CodeChatChoiceResource;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The chat one person chose for the editor of one project.
 *
 * @property string $id
 * @property string $project_id
 * @property string $actor_id
 * @property string $inbox_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('code_chat_choices')]
#[WithoutPolicy('Each person chooses only their own; who may choose is asked by the command that does it.')]
final class CodeChatChoice extends RootModel
{
    use BelongsToOneActor;

    // ----------[ Constructors ]----------

    /**
     * The person's choice for the project, or an unsaved one while they made none.
     */
    public static function ofPerson(string $projectId, Actor $actor): self
    {
        foreach (self::query()->forActor($actor)->inProject($projectId)->option() as $choice) {
            return $choice;
        }

        $choice = new self();

        $choice->project_id = $projectId;

        $choice->setActor($actor);

        return $choice;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the chat as the one chosen, in place of an earlier one.
     */
    public function choose(InboxContract $chat): void
    {
        $this->inbox_id = $chat->id;

        $this->save();

        $this->raise(new CodeChatChosen($this->project_id, $this->actor_id));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): CodeChatChoiceResource
    {
        return CodeChatChoiceResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the choices to those of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function inProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }
}
