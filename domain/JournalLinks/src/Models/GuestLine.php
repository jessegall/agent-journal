<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Models;

use App\Engine\Domains\DomainModel;
use Domain\JournalLinks\Dto\NewGuestLine;
use Domain\JournalLinks\Resources\GuestLineResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The text of one message as a guest of its chat reads it: a name, the plain words and when they were sent.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $message_id
 * @property int $number
 * @property string $original_message_id
 * @property int $original_number
 * @property string $name
 * @property string $body
 * @property Carbon $sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property array<array-key, mixed> $seen_ids
 * @property int $sent_micros
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forMessage(string $messageId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('journal_guest_lines')]
final class GuestLine extends DomainModel
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'seen_ids' => 'array',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The line of a message: a new one, or the one it has with the new words.
     */
    public static function create(NewGuestLine $new): self
    {
        $line = self::query()->forMessage($new->messageId)->option()->getOrCall(static fn (): self => new self());

        $line->fillFromData($new);

        $line->save();

        return $line;
    }

    /**
     * Removes the line of a message and the lines of the answers to it; false when there were none.
     */
    public static function drop(string $messageId): bool
    {
        $own = self::query()->where('message_id', $messageId)->delete();
        $answers = self::query()->where('original_message_id', $messageId)->delete();

        return $own + $answers > 0;
    }

    /**
     * Removes the lines of the chat once no guest link of it stands.
     */
    public static function dropUnused(string $inboxId): void
    {
        if (GuestLink::query()->forInbox($inboxId)->notEnded()->exists()) {
            return;
        }

        self::query()->where('inbox_id', $inboxId)->delete();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether saving it wrote something.
     */
    public function isWritten(): bool
    {
        return $this->wasRecentlyCreated || $this->wasChanged();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): GuestLineResource
    {
        return GuestLineResource::from(['id' => $this->id]);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the line of the message.
     *
     * @param  Builder<self>  $query
     * @param  string  $messageId
     */
    #[Scope]
    protected function forMessage(Builder $query, string $messageId): void
    {
        $query->where('message_id', $messageId);
    }
}
