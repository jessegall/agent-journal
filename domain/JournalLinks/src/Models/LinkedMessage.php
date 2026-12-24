<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use Domain\JournalLinks\Dto\NewLinkedMessage;
use Domain\JournalLinks\Models\Concerns\Api\LinkedMessageRelationApi;
use Domain\JournalLinks\Models\Concerns\Api\LinkedMessageRootApi;
use Domain\JournalLinks\Resources\LinkedMessageResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A message that stands in both journals: its id here, and the id the journal has for it where it was written.
 *
 * @property string $id
 * @property string $journal_link_id
 * @property string $message_id
 * @property string $shared_id
 * @property bool $is_local
 * @property int $revision
 * @property \App\Engine\Options\ClearableOption<string> $delivered_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \Domain\JournalLinks\Models\JournalLink $root
 * @method static \App\Engine\Domains\ModelQuery<static> amongMessages(list<string> $messageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forMessage(string $messageId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> notDelivered()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> waitingAmong(list<string> $messageIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withSharedId(string $sharedId)
 * @method static \App\Engine\Domains\ModelQuery<static> writtenHere()
 * @method static \App\Engine\Domains\ModelQuery<static> writtenThere()
 * @mixin \Eloquent
 */
#[Table('linked_messages')]
final class LinkedMessage extends ChildModel
{
    use LinkedMessageRelationApi;
    use LinkedMessageRootApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_local' => 'boolean',
            'delivered_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its link.
     */
    public static function create(JournalLink $link, NewLinkedMessage $new): self
    {
        $linked = new self();

        $linked->setJournalLink($link);
        $linked->fillFromData($new);

        $linked->save();

        return $linked;
    }

    // ----------[ Mutations ]----------

    /**
     * Notes that the words of this version over there stand here now.
     */
    public function keepRevision(int $revision): void
    {
        $this->revision = max($this->revision, $revision);

        $this->save();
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
    public function asResource(): LinkedMessageResource
    {
        return LinkedMessageResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the message with this id here.
     *
     * @param  Builder<self>  $query
     * @param  string  $messageId
     */
    #[Scope]
    protected function forMessage(Builder $query, string $messageId): void
    {
        $query->where('message_id', $messageId);
    }

    /**
     * Limits the query to the message with this id in the journal it was written in.
     *
     * @param  Builder<self>  $query
     * @param  string  $sharedId
     */
    #[Scope]
    protected function withSharedId(Builder $query, string $sharedId): void
    {
        $query->where('shared_id', $sharedId);
    }

    /**
     * Limits the query to the messages written here that the other journal did not get yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notDelivered(Builder $query): void
    {
        $query->writtenHere()->whereNull('delivered_at');
    }

    /**
     * Limits the query to those of these messages the other journal did not have yet.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $messageIds
     */
    #[Scope]
    protected function waitingAmong(Builder $query, array $messageIds): void
    {
        $query->amongMessages($messageIds)->whereNull('delivered_at');
    }

    /**
     * Limits the query to the messages written here.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function writtenHere(Builder $query): void
    {
        $query->where('is_local', true);
    }

    /**
     * Limits the query to the messages the other journal wrote.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function writtenThere(Builder $query): void
    {
        $query->where('is_local', false);
    }

    /**
     * Limits the query to the newest messages, the newest first.
     *
     * @param  Builder<self>  $query
     * @param  int  $limit
     */
    #[Scope]
    protected function newestFirst(Builder $query, int $limit): void
    {
        $query->latest()->limit($limit);
    }

    /**
     * Limits the query to the messages here that have one of the ids.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $messageIds
     */
    #[Scope]
    protected function amongMessages(Builder $query, array $messageIds): void
    {
        $query->whereIn('message_id', $messageIds);
    }
}
