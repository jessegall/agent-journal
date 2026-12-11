<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use Domain\Chat\Data\ChatEntryData;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Events\ChatMarkCreated;
use Domain\Chat\Events\ChatMarkDeleted;
use Domain\Chat\Resources\ChatMarkResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * A short line about what an actor in a chat is doing, drawn between the chat's messages: the root of the Chat domain.
 *
 * @property string $id
 * @property string $inbox_id
 * @property string $actor_id
 * @property ChatMarkType $type
 * @property string $subject
 * @property Carbon $created_at
 */
#[Table('chat_marks')]
final class ChatMark extends RootModel
{
    protected function casts(): array
    {
        return ['type' => ChatMarkType::class];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the chat mark of the actor in an inbox.
     */
    public static function create(Actor $actor, CreateChatMarkData $data): self
    {
        $mark = new self();
        $mark->inbox_id = $data->inboxId;
        $mark->actor_id = $actor->getKey();
        $mark->type = $data->type;
        $mark->subject = trim($data->subject);
        $mark->save();
        $mark->raise(new ChatMarkCreated($mark->inbox_id, $mark->id));

        return $mark;
    }

    // ----------[ Predicates ]----------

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
     * The mark as an entry of its chat.
     */
    public function asEntry(): ChatEntryData
    {
        $text = trim("{$this->type->value} {$this->subject}");
        $at = $this->created_at->toIso8601String();

        return new ChatEntryData($this->id, ChatEntryType::Mark, $this->actor_id, $text, $at);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the marks of the inbox, earliest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inInbox(Builder $query, string $inboxId): void
    {
        $query->where('inbox_id', $inboxId)->orderBy('created_at')->orderBy('id');
    }
}
