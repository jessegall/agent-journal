<?php

declare(strict_types=1);

namespace App\Messages\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Messages\Contracts\MessageParticipant;
use App\Messages\Contracts\MessageReceiver;
use App\Messages\Contracts\MessageSender;
use App\Messages\Events\MessageRead;
use App\Messages\Events\MessageReadAgain;
use App\Messages\Resources\MessageReadEntryResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $message_id
 * @property string $reader_type
 * @property string $reader_id
 * @property CarbonImmutable $read_at
 * @property CarbonImmutable $last_read_at
 * @property-read Message $message
 *
 * @mixin \Eloquent
 */
final class MessageReadEntry extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    public const string CREATED_AT = 'read_at';

    public $timestamps = false;

    protected $table = 'message_reads';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'immutable_datetime',
            'last_read_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Records the reader's first read of a message it has not read, raising MessageRead, and says whether it did; a
     * concurrent first read of the same reader that inserted first keeps its row, and this one raises nothing.
     */
    public static function create(Message $message, MessageSender&MessageReceiver $reader, CarbonImmutable $at): bool
    {
        $entry = new self();
        $entry->prepare($message, $reader, $at);

        if (! $entry->insertIfAbsent()) {
            return false;
        }

        $entry->raise(new MessageRead($message->id, $message->inbox_id, ActorReference::of($reader)));

        return true;
    }

    // ----------[ Mutations ]----------

    /**
     * The reader read the message again: only its last read time moves.
     */
    public function readAgain(CarbonImmutable $at): void
    {
        $this->last_read_at = $at;
        $this->saveAndAssert();
        $this->raise(new MessageReadAgain($this->message_id, $this->reader_id));
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): MessageReadEntryResource
    {
        return MessageReadEntryResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    // ----------[ Internals ]----------

    private function prepare(Message $message, MessageSender&MessageReceiver $reader, CarbonImmutable $at): void
    {
        $this->message_id = $message->id;
        $this->reader_type = $reader->participantType();
        $this->reader_id = $reader->participantId();
        $this->read_at = $at;
        $this->last_read_at = $at;
    }

    // ----------[ Queries ]----------

    /**
     * The reader's entry for the message; none before the first read.
     */
    public static function findOfReader(Message $message, MessageSender&MessageReceiver $reader): self|null
    {
        return self::query()->ofMessages([$message->id])->ofReader($reader)->first();
    }

    // ----------[ Scopes ]----------

    /**
     * The reader's most recent read, the message it read last.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestOf(Builder $query, MessageParticipant $reader): void
    {
        $query->ofReader($reader)->orderByDesc('last_read_at')->orderByDesc('id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofReader(Builder $query, MessageParticipant $reader): void
    {
        $query->where('reader_type', $reader->participantType())->where('reader_id', $reader->participantId());
    }

    /**
     * The reads by anyone but the reader.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notOfReader(Builder $query, MessageParticipant $reader): void
    {
        $query->whereNot(fn (Builder $read) => $read->ofReader($reader));
    }

    /**
     * The rows of any of the given messages.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function ofMessages(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('message_id', $ids);
    }

    /**
     * The rows with their message loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withMessage(Builder $query): void
    {
        $query->with('message');
    }
}
