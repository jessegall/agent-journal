<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Dto\WorkWords;
use Domain\Core\Agents\Enums\WorkMessageType;
use Domain\Core\Agents\Events\WorkMessageCreated;
use Domain\Core\Agents\Models\Concerns\Api\WorkMessageRelationApi;
use Domain\Core\Agents\Resources\WorkMessageResource;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One message between an agent and its child agent, kept in the order it was written. For a child agent of the journal
 * the message of their inbox holds the text.
 *
 * @property string $id
 * @property string $agent_id
 * @property ClearableOption<string> $message_id
 * @property WorkMessageType $type
 * @property bool $is_by_assignee
 * @property ClearableOption<string> $title
 * @property ClearableOption<string> $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $changed_files
 * @property-read bool $requests_answer
 * @property-read ClearableOption<string> $replies_to_message_id
 * @property-read Agent $agent
 * @property-read Message|null $message
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forMessage(string $messageId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withChild(string $agentId)
 * @method static \App\Engine\Domains\ModelQuery<static> withChildren(list<string> $agentIds)
 * @method static \App\Engine\Domains\ModelQuery<static> withReplyFacts()
 *
 * @mixin \Eloquent
 */
final class WorkMessage extends RootModel
{
    use WorkMessageRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => WorkMessageType::class,
            'is_by_assignee' => 'boolean',
            'changed_files' => 'integer',
            'message_id' => ClearableOption::class,
            'title' => ClearableOption::class,
            'body' => ClearableOption::class,
            'requests_answer' => 'boolean',
            'replies_to_message_id' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps what the child agent and its agent wrote each other, with how many files the child agent changed by then.
     * The subject is what the agent worked on, such as its chat.
     *
     * @param  Agent  $child
     * @param  WorkWords  $words
     * @param  string  $subject
     * @param  int  $changedFiles
     * @param  Option<string>  $bulkId  the same for each message of one that went to several agents
     * @return self
     */
    public static function create(
        Agent $child,
        WorkWords $words,
        string $subject,
        int $changedFiles,
        Option $bulkId = new None(),
    ): self {
        $message = new self();

        $message->setAgent($child);

        $message->fillFromData($words);

        $message->changed_files = $changedFiles;

        $message->save();

        foreach ($child->findParent() as $parent) {
            $message->raise(new WorkMessageCreated(
                $child->id,
                $child->actor_id,
                $child->number,
                $message->id,
                $parent->actor_id,
                $subject,
                $message->type,
                $child->isNative(),
                $bulkId,
            ));
        }

        return $message;
    }

    // ----------[ Relations ]----------

    /**
     * The child agent.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * The message of the inbox that holds the text; none for one the agent kept itself.
     *
     * @return BelongsTo<Message, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): WorkMessageResource
    {
        return WorkMessageResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps what was written with the child agent.
     *
     * @param  Builder<self>  $query
     * @param  string  $agentId
     */
    #[Scope]
    protected function withChild(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
    }

    /**
     * Keeps what was written with any of the child agents.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $agentIds
     */
    #[Scope]
    protected function withChildren(Builder $query, array $agentIds): void
    {
        $query->whereIn('agent_id', $agentIds);
    }

    /**
     * Adds to each whether its message asked for an answer, false without one, and which message it replies to.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withReplyFacts(Builder $query): void
    {
        $query->withExists(['message as requests_answer' => self::askingForAnswer(...)]);
        $query->withAggregate('message as replies_to_message_id', 'replies_to_message_id');
    }

    /**
     * Keeps the message when it asked for an answer.
     *
     * @param  Builder<Message>  $messages
     */
    private static function askingForAnswer(Builder $messages): void
    {
        $messages->where('requests_answer', true);
    }

    /**
     * Keeps the one that stands for the message of an inbox.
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
