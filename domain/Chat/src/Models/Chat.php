<?php

declare(strict_types=1);

namespace Domain\Chat\Models;

use App\Inboxes\Models\Inbox;
use App\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PhpOption\Option;

/**
 * An inbox seen as a chat: the same row, with the records a chat has of its own, such as the marks shown in it.
 *
 * @property-read Collection<int, ActivityMark> $marks
 */
final class Chat extends Inbox
{
    protected $table = 'inboxes';

    // ----------[ Getters ]----------

    /**
     * A chat is linked and named as the inbox it is.
     */
    public function getMorphClass(): string
    {
        return Inbox::linkType();
    }

    /**
     * The mark that stands for the source in this chat, none when the source was never shown here.
     *
     * @return Option<ActivityMark>
     */
    public function markOf(RecordIdentity $source): Option
    {
        return Option::fromValue($this->marks()->forSource($source)->first());
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<ActivityMark, $this>
     */
    public function marks(): HasMany
    {
        return $this->hasMany(ActivityMark::class, 'chat_id');
    }
}
