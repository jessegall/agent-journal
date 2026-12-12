<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\HasChronologicalOrder;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Chat\Events\ChatMarkUpdated;
use Domain\Chat\Resources\ChatMarkResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Optional;

/**
 * A short line about what an actor in a chat is doing, drawn between the chat's messages: the root of the Chat domain.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property ChatMarkType $type
 * @property string $subject
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Option<string> $icon
 * @property DataCollection<int, ChatMarkDetailData> $details
 * @property Option<string> $tool_call_id
 *
 * @method static \App\Engine\Domains\ModelQuery<static> inInboxOldestFirst(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestPerInbox(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> ofRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> ofToolCall(string $toolCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_marks')]
final class ChatMark extends RootModel
{
    use HasChronologicalOrder;

    /**
     * The word a refused tool call shows, and the detail that holds why it was refused.
     */
    public const string REFUSAL_LABEL = 'Refused';

    #[Override]
    protected function casts(): array
    {
        return [
            'type' => ChatMarkType::class,
            'icon' => OptionCast::class,
            'tool_call_id' => OptionCast::class,
            'details' => DataCollection::class.':'.ChatMarkDetailData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the chat mark of the actor in an inbox, showing a tool call when it is given one.
     *
     * @param  Option<string>  $toolCallId
     * @return self
     */
    public static function create(Actor $actor, string $inboxId, CreateChatMarkData $data, Option $toolCallId): self
    {
        $mark = new self();
        $mark->inbox_id = $inboxId;
        $mark->actor_id = $actor->getKey();
        $mark->type = $data->type;
        $mark->subject = trim($data->subject);
        $mark->icon = self::iconValueOf($data);
        $mark->tool_call_id = $toolCallId;
        $mark->details = ChatMarkDetailData::collect(self::detailsOf($data), DataCollection::class);
        $mark->save();
        $mark->raise(new ChatMarkCreated($mark->inbox_id, $mark->id));

        return $mark;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the mark the detail: a new one at the end, or a new value for one of the same label.
     */
    public function updateWith(UpdateChatMarkData $data): void
    {
        $details = array_column($this->details->toArray(), 'value', 'label');
        $details[$data->label] = $data->value;
        $this->details = ChatMarkDetailData::collect(ChatMarkDetailData::listOf($details), DataCollection::class);
        $this->save();
        $this->raise(new ChatMarkUpdated($this->inbox_id, $this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the journal refused the tool call the mark shows.
     */
    public function isRefused(): bool
    {
        $labels = array_column($this->details->toArray(), 'label');

        return in_array(self::REFUSAL_LABEL, $labels, true);
    }

    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ChatMarkDeleted($this->inbox_id, $this->id));

        return $deleted;
    }

    // ----------[ Getters ]----------

    #[Override]
    public function asResource(): ChatMarkResource
    {
        return ChatMarkResource::from($this);
    }

    /**
     * The line the mark shows: what the agent is doing and on what, what the actor did, or that its record is gone.
     */
    public function text(): string
    {
        if ($this->type === ChatMarkType::Activity) {
            return $this->subject;
        }

        if ($this->isRefused()) {
            return self::REFUSAL_LABEL;
        }

        if ($this->type === ChatMarkType::Record) {
            return "This {$this->record()->get()->type} was deleted.";
        }

        return trim("{$this->type->value} {$this->subject}");
    }

    /**
     * The record the mark gives a place in the chat; none for a mark of anything else.
     *
     * @return Option<RecordReference>
     */
    public function record(): Option
    {
        if ($this->type !== ChatMarkType::Record) {
            return None::create();
        }

        return new Some(RecordReference::fromText($this->subject));
    }

    /**
     * The name of the tool the mark shows the use of; none for a refused call and for any other mark.
     *
     * @return Option<string>
     */
    public function usedTool(): Option
    {
        $isUse = $this->type === ChatMarkType::Using && ! $this->isRefused();

        return Option::fromValue($this->subject)->filter(static fn (): bool => $isUse);
    }

    /**
     * The details the mark's dialog shows, in the order the mark keeps them.
     *
     * @return list<ChatMarkDetailData>
     */
    public function shownDetails(): array
    {
        return $this->details->items();
    }

    /**
     * The icon the mark shows: its own, or else its type's.
     */
    public function shownIcon(): Icon
    {
        return $this->icon->map(Icon::from(...))->getOrElse($this->type->icon());
    }

    // ----------[ Internals ]----------

    /**
     * The value of the icon the data gives the mark; none when it gives none.
     *
     * @return Option<string>
     */
    private static function iconValueOf(CreateChatMarkData $data): Option
    {
        if ($data->icon instanceof Optional) {
            return None::create();
        }

        return new Some($data->icon->value);
    }

    /**
     * The details the data gives the mark; none when it gives none.
     *
     * @return list<ChatMarkDetailData>
     */
    private static function detailsOf(CreateChatMarkData $data): array
    {
        if ($data->details instanceof Optional) {
            return [];
        }

        return ChatMarkDetailData::listOf($data->details);
    }

    // ----------[ Scopes ]----------

    /**
     * The marks that give the record its place in a chat.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRecord(Builder $query, RecordReference $record): void
    {
        $query->where('type', ChatMarkType::Record)->where('subject', $record->toText());
    }

    /**
     * The newest mark of the inbox, when it says that the turn of its agent was stopped.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function turnStoppedIn(Builder $query, string $inboxId): void
    {
        $query->newestPerInbox([$inboxId])->where('type', ChatMarkType::Stopped);
    }

    /**
     * The mark of one tool call.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofToolCall(Builder $query, string $toolCallId): void
    {
        $query->where('tool_call_id', $toolCallId);
    }

    /**
     * Limits the query to the newest mark of each of the inboxes.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $inboxIds
     */
    #[Scope]
    protected function newestPerInbox(Builder $query, array $inboxIds): void
    {
        $query->whereIn('inbox_id', $inboxIds)->whereNotExists(
            static fn (Query\Builder $newer) => $newer->from('chat_marks as newer')->whereColumn('newer.inbox_id', 'chat_marks.inbox_id')->whereColumn('newer.id', '>', 'chat_marks.id'),
        );
    }

    /**
     * Limits the query to the marks of the inbox.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }
}
