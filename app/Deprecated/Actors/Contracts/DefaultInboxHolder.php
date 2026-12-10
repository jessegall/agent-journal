<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Contracts;

use App\Messages\Exceptions\InboxUnavailable;

/**
 * An actor that names one inbox as its default, the one it is written to when nobody names another; the inbox itself
 * knows nothing of it.
 *
 * @deprecated
 */
interface DefaultInboxHolder
{
    /**
     * The actor of this id, whatever it may do now: retired or not yet admitted, it still names its inbox.
     */
    public static function findHolder(string $id): static;

    /**
     * The actor of this id under its row lock, whatever it may do now.
     */
    public static function findLockedHolder(string $id): static;

    /**
     * @throws InboxUnavailable while the actor names no default inbox
     */
    public function defaultInboxId(): string;

    /**
     * Whether the actor names a default inbox yet.
     */
    public function hasDefaultInbox(): bool;

    /**
     * Names the plain inbox on this locked actor row.
     */
    public function nameDefaultInbox(string $inboxId): void;

    /**
     * Takes the saved inbox into this already loaded model.
     */
    public function rememberDefaultInbox(string $inboxId): void;
}
