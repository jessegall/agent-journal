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
 * One thing an agent and its subagent wrote each other, kept in the order it happened. For a subagent of the journal the
 * message of their inbox holds the text.
 *
 * @property string $id
 * @property string $agent_id
 * @property SubagentMessageType $type
 * @property bool $is_by_subagent
 * @property int $changed_files
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $message_id
 * @property ClearableOption<string> $title
 * @property ClearableOption<string> $body
 * @property-read Agent $agent
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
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
        $message->type = $words->type;
        $message->is_by_subagent = $words->isBySubagent;
        $message->title = $words->title;
        $message->body = $words->body;
        $message->message_id = $words->messageId;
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
}
