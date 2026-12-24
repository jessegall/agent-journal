<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\JournalLinks\Dto\NewLinkChange;
use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Models\Concerns\Api\LinkChangeRelationApi;
use Domain\JournalLinks\Models\Concerns\Api\LinkChangeRootApi;
use Domain\JournalLinks\Resources\LinkChangeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * Something that changed here and waits until the other journal has it. It holds no words: those are read when it is
 * sent.
 *
 * @property string $id
 * @property string $journal_link_id
 * @property int $number
 * @property LinkChangeType $type
 * @property string $message_id
 * @property int $revision
 * @property \App\Engine\Options\ClearableOption<string> $actor_id
 * @property \App\Engine\Options\ClearableOption<\Domain\Core\Inboxes\Enums\Reaction> $reaction
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \Domain\JournalLinks\Models\JournalLink $root
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> ofWrittenMessages()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> upTo(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> withSubjectOf(\Domain\JournalLinks\Dto\NewLinkChange $new)
 * @mixin \Eloquent
 */
#[Table('link_changes')]
final class LinkChange extends ChildModel
{
    use LinkChangeRelationApi;
    use LinkChangeRootApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => LinkChangeType::class,
            'actor_id' => ClearableOption::class,
            'reaction' => ClearableOption::asCast(Reaction::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its link, with the next number of it.
     */
    public static function create(JournalLink $link, NewLinkChange $new): self
    {
        $change = new self();

        $change->setJournalLink($link);

        $change->fillFromData($new);

        $change->number = $link->last_number;

        $change->save();

        return $change;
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

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): LinkChangeResource
    {
        return LinkChangeResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Gives the changes in the order they happened.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('number');
    }

    /**
     * Gives the changes with the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    /**
     * Limits the query to what waits about the same subject as this change: the message, or what one actor did with it.
     *
     * @param  Builder<self>  $query
     * @param  NewLinkChange  $new
     */
    #[Scope]
    protected function withSubjectOf(Builder $query, NewLinkChange $new): void
    {
        $query->whereIn('type', $new->type->rivals())
            ->where('message_id', $new->messageId)
            ->where('revision', $new->revision);

        foreach ($new->actorId as $actorId) {
            $query->where('actor_id', $actorId);
        }

        foreach ($new->reaction as $reaction) {
            $query->where('reaction', $reaction);
        }
    }

    /**
     * Limits the query to the messages that were written or changed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofWrittenMessages(Builder $query): void
    {
        $query->where('type', LinkChangeType::Written);
    }

    /**
     * Limits the query to the changes up to the number.
     *
     * @param  Builder<self>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function upTo(Builder $query, int $number): void
    {
        $query->where('number', '<=', $number);
    }
}
