<?php

declare(strict_types=1);

namespace Domain\Chat\Models\Concerns;

use Domain\Chat\Models\Chat;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record a chat owns, such as a mark, a dock entry or a pin: it names its chat in chat_id.
 *
 * @mixin Model
 *
 * @property string $chat_id
 * @property-read Chat $chat
 *
 * @deprecated
 */
trait BelongsToChat
{
    /**
     * @return BelongsTo<Chat, $this>
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(Chat::class, 'chat_id');
    }

    /**
     * The records of the chat.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function inChat(Builder $query, string $chatId): void
    {
        $query->where($query->qualifyColumn('chat_id'), $chatId);
    }

    protected function assignToChat(string $chatId): void
    {
        $this->chat_id = $chatId;
    }
}
