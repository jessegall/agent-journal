<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Casts\OptionCast;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Http\Enums\Icon;
use Domain\Chat\Data\ChatMarkDetailData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\UpdateChatMarkData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Chat\Events\ChatMarkUpdated;
use Domain\Chat\Exceptions\ChatQuestionRefused;
use Domain\Chat\Resources\ChatMarkResource;
use Domain\Chat\Support\ToolUseLabel;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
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
 * @method static \App\Engine\Domains\ModelQuery<static> ofQuestion(string $questionId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofToolCall(string $toolCallId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_marks')]
final class ChatMark extends RootModel
{
    /**
     * The word a refused tool call shows, and the detail that holds why it was refused.
     */
    public const string REFUSAL_LABEL = 'Refused';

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

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ChatMarkDeleted($this->inbox_id, $this->id));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): ChatMarkResource
    {
        return ChatMarkResource::from($this);
    }

    /**
     * The line the mark shows: the words of the tool used, what the agent is doing and on what, or what the actor did.
     */
    public function text(): string
    {
        if ($this->type === ChatMarkType::Activity) {
            return $this->subject;
        }

        if ($this->isRefused()) {
            return self::REFUSAL_LABEL;
        }

        if ($this->type === ChatMarkType::Using) {
            return ToolUseLabel::of($this->subject);
        }

        return trim("{$this->type->value} {$this->subject}");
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a question that was not asked in the inbox.
     */
    public static function assertHoldsQuestion(string $inboxId, string $questionId): void
    {
        $isInInbox = self::query()->ofQuestion($questionId)->inInboxOldestFirst($inboxId)->exists();

        if (! $isInInbox) {
            throw ChatQuestionRefused::ofAnotherChat();
        }
    }

    // ----------[ Internals ]----------

    /**
     * The chat's newest mark; none for a chat without marks.
     *
     * @return Option<self>
     */
    private static function newestOf(string $inboxId): Option
    {
        return self::query()->newestPerInbox([$inboxId])->option();
    }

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

    // ----------[ Queries ]----------

    /**
     * Whether the chat's newest mark says its agent's turn was stopped.
     */
    public static function isTurnStoppedIn(string $inboxId): bool
    {
        return self::newestOf($inboxId)->map(static fn (self $mark): bool => $mark->type === ChatMarkType::Stopped)->getOrElse(false);
    }

    // ----------[ Scopes ]----------

    /**
     * The mark of one question.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofQuestion(Builder $query, string $questionId): void
    {
        $query->where('type', ChatMarkType::Question)->where('subject', $questionId);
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
     * Limits the query to the marks of the inbox, earliest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inInboxOldestFirst(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId)->orderBy('created_at')->orderBy('id');
    }
}
