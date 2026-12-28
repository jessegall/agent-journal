<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use Domain\Chat\Data\StartedChatData;
use Domain\Chat\Dto\ChatStartRequest;
use Domain\Chat\Enums\ChatStartAction;
use Domain\Chat\Exceptions\ChatStartRefused;
use Domain\Chat\Resources\ChatStartReceiptResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * The chat a request with a key started. It outlives that chat, so the same request never starts it anew.
 *
 * @property string $id
 * @property string $actor_id
 * @property ChatStartAction $action
 * @property string $key_digest
 * @property string $input_digest
 * @property string $agent_actor_id
 * @property string $inbox_id
 * @property ClearableOption<string> $placement
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forRequest(\Domain\Chat\Dto\ChatStartRequest $request)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('chat_start_receipts')]
final class ChatStartReceipt extends RootModel
{
    use BelongsToOneActor;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'action' => ChatStartAction::class,
            'placement' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The receipt of the chat the request of this actor started.
     */
    public static function create(Actor $actor, ChatStartRequest $request, StartedChatData $chat): self
    {
        $receipt = new self();

        $receipt->setActor($actor);

        $receipt->fillFromData($request);

        $receipt->agent_actor_id = $chat->agentActorId;
        $receipt->placement = $chat->placement;
        $receipt->inbox_id = $chat->inbox->id;

        $receipt->save();

        return $receipt;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ChatStartReceiptResource
    {
        return ChatStartReceiptResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a request with other choices under the same key.
     */
    public function assertSameInput(ChatStartRequest $request): void
    {
        if ($this->input_digest !== $request->inputDigest) {
            throw ChatStartRefused::keyReused();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * The receipt of this action under this key.
     *
     * @param  Builder<self>  $query
     * @param  ChatStartRequest  $request
     */
    #[Scope]
    protected function forRequest(Builder $query, ChatStartRequest $request): void
    {
        $query->where('action', $request->action)->where('key_digest', $request->keyDigest);
    }
}
