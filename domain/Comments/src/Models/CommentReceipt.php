<?php

declare(strict_types=1);

namespace Domain\Comments\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use Domain\Comments\Models\Concerns\Api\CommentReceiptRelationApi;
use Domain\Comments\Resources\CommentReceiptResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * What came of a comment at one agent: when it was notified of it, and when it first read it.
 *
 * @property string $id
 * @property string $comment_id
 * @property string $actor_id
 * @property Carbon $told_at
 * @property ClearableOption<string> $first_read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Comment $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> furthestOfEachComment()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('comment_receipts')]
final class CommentReceipt extends ChildModel
{
    use BelongsToOneActor;
    use CommentReceiptRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'told_at' => 'datetime',
            'first_read_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its comment, when the actor is notified of it.
     */
    public static function create(Comment $comment, Actor $actor): self
    {
        $receipt = new self();

        $receipt->setActor($actor);
        $receipt->setComment($comment);

        $receipt->told_at = Carbon::now();

        $receipt->save();

        return $receipt;
    }

    // ----------[ Mutations ]----------

    /**
     * Records that the actor read the comment; the first time stays.
     */
    public function markRead(): void
    {
        if ($this->isRead()) {
            return;
        }

        $this->first_read_at = Carbon::now()->toAtomString();

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Comment, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'comment_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor read the comment.
     */
    public function isRead(): bool
    {
        return $this->first_read_at->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): CommentReceiptResource
    {
        return CommentReceiptResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps one receipt of each comment: of the first agent told of it that read it, or else of the first told of it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function furthestOfEachComment(Builder $query): void
    {
        $query->distinct('comment_id')->reorder('comment_id')->orderByRaw('first_read_at is null')->orderBy('id');
    }
}
