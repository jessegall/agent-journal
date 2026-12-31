<?php

declare(strict_types=1);

namespace Domain\Code\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use Domain\Code\Data\CodeCommentData;
use Domain\Code\Events\CodeCommentCreated;
use Domain\Code\Events\CodeCommentReopened;
use Domain\Code\Events\CodeCommentResolved;
use Domain\Code\Resources\CodeCommentResource;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Projects\Contracts\ProjectContract;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A comment or a question on lines of a file: where the lines stand, and the message it went out with.
 *
 * @property string $id
 * @property string $project_id
 * @property string $path
 * @property int $first_line
 * @property string $code
 * @property ClearableOption<string> $quote
 * @property ClearableOption<string> $quote_before
 * @property ClearableOption<string> $quote_after
 * @property ClearableOption<int> $quote_start
 * @property string $inbox_id
 * @property string $message_id
 * @property string $actor_id
 * @property bool $is_question
 * @property bool $is_resolved
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> atPath(string $path)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> inProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unresolved()
 *
 * @mixin \Eloquent
 */
#[Table('code_comments')]
final class CodeComment extends RootModel
{
    use BelongsToOneActor;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_question' => false,
        'is_resolved' => false,
    ];

    /**
     * {@inheritDoc}
     *
     * @column quote ClearableOption<string>
     * @column quote_before ClearableOption<string>
     * @column quote_after ClearableOption<string>
     * @column quote_start ClearableOption<int>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'quote' => ClearableOption::class,
            'quote_before' => ClearableOption::class,
            'quote_after' => ClearableOption::class,
            'quote_start' => ClearableOption::class,
            'is_question' => 'boolean',
            'is_resolved' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps where the comment the actor sent with the message stands.
     */
    public static function create(
        ProjectContract $project,
        MessageHeader $message,
        Actor $actor,
        CodeCommentData $data,
    ): self {
        $comment = new self();

        $comment->setAttribute('quote', $data->quote->getOrElse(null));
        $comment->setAttribute('quote_before', $data->quoteBefore->getOrElse(null));
        $comment->setAttribute('quote_after', $data->quoteAfter->getOrElse(null));
        $comment->setAttribute('quote_start', $data->quoteStart->getOrElse(null));
        $comment->setActor($actor);

        $comment->project_id = $project->id;
        $comment->path = $data->path;
        $comment->first_line = $data->firstLine;
        $comment->code = $data->code;

        $comment->inbox_id = $message->inboxId;
        $comment->message_id = $message->id;
        $comment->is_question = $data->isQuestion;

        $comment->save();

        $comment->raise(new CodeCommentCreated($comment->project_id, $comment->id));

        return $comment;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the mark off the lines; a resolved one stays resolved.
     */
    public function resolve(): void
    {
        if ($this->is_resolved) {
            return;
        }

        $this->is_resolved = true;

        $this->saveChange(new CodeCommentResolved($this->project_id, $this->id));
    }

    /**
     * Puts a resolved comment back on its lines.
     */
    public function reopen(): void
    {
        if (! $this->is_resolved) {
            return;
        }

        $this->is_resolved = false;

        $this->saveChange(new CodeCommentReopened($this->project_id, $this->id));
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): CodeCommentResource
    {
        return CodeCommentResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the comments to those of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function inProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Limits the comments to those on the file.
     *
     * @param  Builder<self>  $query
     * @param  string  $path
     */
    #[Scope]
    protected function atPath(Builder $query, string $path): void
    {
        $query->where('path', $path);
    }

    /**
     * Limits the comments to those not dealt with.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unresolved(Builder $query): void
    {
        $query->where('is_resolved', false);
    }

    // ----------[ Internals ]----------

    /**
     * Saves the change and raises it.
     */
    private function saveChange(CodeCommentResolved|CodeCommentReopened $event): void
    {
        $this->save();

        $this->raise($event);
    }
}
