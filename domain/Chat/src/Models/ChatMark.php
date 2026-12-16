<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\HasChronologicalOrder;
use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use App\Enums\Icon;
use Carbon\CarbonInterface;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\RefuseChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Chat\Events\ChatMarkUpdated;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Models\Inbox;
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
 * @property Option<string> $answer_message_id
 *
 * @method static \App\Engine\Domains\ModelQuery<static> firstUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> inInbox(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUpTo(int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestAfter(\App\Engine\Domains\ChronologicalPosition $after, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> nearestBefore(\App\Engine\Domains\ChronologicalPosition $before, int $limit)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestPerInbox(list<string> $inboxIds)
 * @method static \App\Engine\Domains\ModelQuery<static> ofRecord(\App\Engine\Records\RecordReference $record)
 * @method static \App\Engine\Domains\ModelQuery<static> ofToolCall(string $toolCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> turnStoppedIn(string $inboxId)
 *
 * @mixin \Eloquent
 */
#[Table('chat_marks')]
final class ChatMark extends RootModel
{
    use HasChronologicalOrder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => ChatMarkType::class,
            'icon' => OptionCast::class,
            'tool_call_id' => OptionCast::class,
            'answer_message_id' => OptionCast::class,
            'details' => DataCollection::class.':'.ChatMarkDetailData::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the chat mark of the actor in an inbox, showing a tool call when it is given one.
     *
     * @param  Actor  $actor
     * @param  Inbox  $inbox
     * @param  Option<string>  $toolCallId
     * @param  CreateChatMarkData  $data
     * @return self
     */
    public static function create(
        Actor $actor,
        Inbox $inbox,
        Option $toolCallId,
        MarkWriter $writer,
        CreateChatMarkData $data,
    ): self {
        $mark = new self();

        $mark->fillFromData($data, self::columnValueOf(...));

        $mark->assertWrittenBy($writer, $inbox);

        $mark->inbox_id = $inbox->id;
        $mark->actor_id = $actor->getKey();
        $mark->tool_call_id = $toolCallId;

        $mark->save();

        $mark->raise(new ChatMarkCreated($mark->inbox_id, $mark->id));

        return $mark;
    }

    /**
     * Refuses a Working mark from a writer outside its chat, or from a run that works in another chat; the marks the
     * journal writes itself pass.
     */
    private function assertWrittenBy(MarkWriter $writer, Inbox $inbox): void
    {
        if ($this->type->isNot(ChatMarkType::Working)) {
            return;
        }

        if (! $writer->isMember) {
            throw ChatMarkRefused::notMember();
        }

        $chatSubject = InboxSubject::of($inbox->id);
        $isWrongChat = $writer->runSubject->filterNot(static fn (string $subject): bool => $subject === $chatSubject)->isDefined();

        if ($isWrongChat) {
            throw ChatMarkRefused::wrongChat();
        }
    }

    // ----------[ Mutations ]----------

    /**
     * Marks the tool call as refused, keeping the reason among its details.
     */
    public function refuse(RefuseChatMarkData $data): void
    {
        $this->type = ChatMarkType::Refused;

        $this->setDetail(__('chat.mark.refusal_label'), $data->reason);

        $this->save();

        $this->raise(new ChatMarkUpdated($this->inbox_id, $this->id));
    }

    /**
     * Gives the mark the detail: a new one at the end, or a new value for one of the same label.
     */
    public function updateWith(UpdateChatMarkData $data): void
    {
        $this->setDetail($data->label, $data->value);

        $this->save();

        $this->raise(new ChatMarkUpdated($this->inbox_id, $this->id));
    }

    /**
     * Records the message that holds the answer to the question the mark stands for.
     */
    public function recordReply(string $messageId): void
    {
        $this->answer_message_id = new Some($messageId);

        $this->save();

        $this->raise(new ChatMarkUpdated($this->inbox_id, $this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the answer to the question the mark stands for is written in its chat already.
     */
    public function holdsReply(): bool
    {
        return $this->answer_message_id->isDefined();
    }

    /**
     * Whether the journal refused the tool call the mark shows.
     */
    public function isRefused(): bool
    {
        return $this->type->is(ChatMarkType::Refused);
    }

    /**
     * Deletes the Working mark the actor wrote; any other mark is refused.
     */
    public function deleteBy(Actor $actor): void
    {
        $isCallersWorkingMark = $this->type->is(ChatMarkType::Working) && $this->actor_id === $actor->getKey();

        if (! $isCallersWorkingMark) {
            throw ChatMarkRefused::notWrittenByCaller();
        }

        $this->delete();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new ChatMarkDeleted($this->inbox_id, $this->id));

        return $deleted;
    }

    /**
     * Whether the mark stops a run that started at that time; a run that started at or after the stop is a new turn.
     */
    public function stopsRunStartedAt(CarbonInterface $runStart): bool
    {
        return $this->type->is(ChatMarkType::Stopped) && $this->created_at > $runStart;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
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
        if ($this->type->is(ChatMarkType::Activity)) {
            return $this->subject;
        }

        if ($this->isRefused()) {
            return __('chat.mark.refusal_label');
        }

        if ($this->type->is(ChatMarkType::Record)) {
            return __('chat.mark.text', ['type' => $this->record()->get()->type]);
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
        if ($this->type->isNot(ChatMarkType::Record)) {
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
        $isUse = $this->type->is(ChatMarkType::Using);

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
     * Gives the mark the detail: a new one at the end, or a new value for one of the same label.
     */
    private function setDetail(string $label, string $value): void
    {
        $details = array_column($this->details->toArray(), 'value', 'label');

        $details[$label] = $value;

        $this->details = ChatMarkDetailData::collect(ChatMarkDetailData::listOf($details), DataCollection::class);
    }

    /**
     * The value its column holds for a given one: an icon by its name, and the details as a list.
     */
    private static function columnValueOf(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Icon => $value->value,
            is_array($value) => ChatMarkDetailData::listOf($value),
            default => $value,
        };
    }

    // ----------[ Scopes ]----------

    /**
     * The marks that give the record its place in a chat.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function ofRecord(Builder $query, RecordReference $record): void
    {
        $query->where('type', ChatMarkType::Record)->where('subject', $record->toText());
    }

    /**
     * The marks that place the record in a chat: its record mark, or for a command the mark of the tool call that ran it.
     *
     * @param  Builder<self>  $query
     * @param  RecordReference  $record
     */
    #[Scope]
    protected function holdingRecord(Builder $query, RecordReference $record): void
    {
        $toolCallIds = Process::query()->toolCallIdOf($record->id);

        $query->where(static function (Builder $holding) use ($record, $toolCallIds): void {
            $holding->ofRecord($record)->orWhereIn('tool_call_id', $toolCallIds);
        });
    }

    /**
     * The newest mark of the inbox, when it says that the turn of its agent was stopped.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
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
     * @param  string  $toolCallId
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
     * @param  string  $inboxId
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId);
    }
}
