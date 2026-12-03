<?php

declare(strict_types=1);

namespace App\Actors\Contracts;

use App\Messages\Exceptions\InboxUnavailable;
use Closure;

/**
 * An actor that names one inbox as its default, the one it is written to when nobody names another; the inbox itself
 * knows nothing of it.
 */
interface DefaultInboxHolder
{
    /**
     * The actor of this id, whatever it may do now: retired or not yet admitted, it still names its inbox.
     */
    public static function findHolder(string $id): static;

    /**
     * @throws InboxUnavailable while the actor names no default inbox
     */
    public function defaultInboxId(): string;

    /**
     * Opens and names a default inbox once under the actor's row lock.
     *
     * @param  Closure(): string  $open
     */
    public function giveDefaultInbox(Closure $open): void;
}
