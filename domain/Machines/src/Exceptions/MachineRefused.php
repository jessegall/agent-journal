<?php

declare(strict_types=1);

namespace Domain\Machines\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A request from or about a machine that the journal cannot accept.
 */
final class MachineRefused extends DomainRefusal
{
    /**
     * The actor's chat includes someone whose work does not belong to this user.
     */
    public static function sharedChat(): self
    {
        return new self('machine_shared_chat', __('machines.shared_chat'), 'machine');
    }

    /**
     * The worker's key did not match a connected machine.
     */
    public static function keyRefused(): self
    {
        return new self('key_refused', __('machines.key_refused'));
    }

    /**
     * The server could not make the keys of the journal.
     */
    public static function keysNotMade(): self
    {
        return new self('keys_not_made', __('machines.keys_not_made'));
    }

    /**
     * The same refusal for an unknown, expired or used line.
     */
    public static function lineExpired(): self
    {
        return new self('line_expired', __('machines.line_expired'), 'code');
    }

    /**
     * The owner has another connected machine with this name.
     */
    public static function nameTaken(): self
    {
        return new self('name_taken', __('machines.name_taken'), 'name');
    }
}
