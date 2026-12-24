<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use Domain\Core\Agents\Dto\SubagentWords;
use Domain\Core\Agents\Enums\SubagentMessageType;
use Domain\Core\Agents\Events\SubagentMessageCreated;
use Domain\Core\Agents\Models\Concerns\Api\SubagentMessageRelationApi;
use Domain\Core\Agents\Resources\SubagentMessageResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One message between an agent and its subagent, kept in the order it was written. For a subagent of the journal the
 * message of their inbox holds the text.
 *
 * @property string $id
 * @property string $agent_id
 * @property \App\Engine\Options\ClearableOption<string> $message_id
 * @property SubagentMessageType $type
 * @property bool $is_by_subagent
 * @property \App\Engine\Options\ClearableOption<string> $title
 * @property \App\Engine\Options\ClearableOption<string> $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $changed_files
 * @property-read \Domain\Core\Agents\Models\Agent $agent
 * @method static \App\Engine\Domains\ModelQuery<static> forMessage(string $messageId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withSubagent(string $agentId)
 * @mixin \Eloquent
 */
#[Table('subagent_messages')]
final class SubagentMessage extends RootModel
{
    use SubagentMessageRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => SubagentMessageType::class,
            'is_by_subagent' => 'boolean',
            'changed_files' => 'integer',
            'message_id' => ClearableOption::class,
            'title' => ClearableOption::class,
            'body' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps what the subagent and its agent wrote each other, with how many files the subagent changed by then. The
     * subject is what the agent worked on, such as its chat.
     */
    public static function create(Agent $subagent, SubagentWords $words, string $subject, int $changedFiles): self
    {
        $message = new self();

        $message->setAgent($subagent);

        $message->fillFromData($words);

        $message->changed_files = $changedFiles;

        $message->save();

        foreach ($subagent->findParent() as $parent) {
            $message->raise(new SubagentMessageCreated(
                $subagent->id,
                $subagent->actor_id,
                $subagent->number,
                $message->id,
                $parent->actor_id,
                $subject,
            ));
        }

        return $message;
    }

    // ----------[ Relations ]----------

    /**
     * The subagent.
     *
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SubagentMessageResource
    {
        return SubagentMessageResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps what was written with the subagent.
     *
     * @param  Builder<self>  $query
     * @param  string  $agentId
     */
    #[Scope]
    protected function withSubagent(Builder $query, string $agentId): void
    {
        $query->where('agent_id', $agentId);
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
