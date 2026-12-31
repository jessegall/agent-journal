<?php

declare(strict_types=1);

namespace Domain\Machines\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Throwable;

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
     * The line has the request of another key than the one the yes was for.
     */
    public static function requestChanged(): self
    {
        return new self('request_changed', __('machines.request_changed'), 'machine');
    }

    /**
     * The machine reports another room than the one the yes was for.
     */
    public static function roomChanged(): self
    {
        return new self('room_changed', __('machines.room_changed'), 'machine');
    }

    /**
     * Another machine has this key.
     */
    public static function keyTaken(): self
    {
        return new self('key_taken', __('machines.key_taken'), 'machine');
    }

    /**
     * Neither the https address nor the own network leads to the journal.
     */
    public static function noDoor(): self
    {
        return new self('no_door', __('machines.no_door'), 'machine');
    }

    /**
     * The own network has no address for a line yet.
     */
    public static function noAddress(Throwable $starting): self
    {
        return new self('no_address', $starting->getMessage(), 'machine', $starting);
    }

    /**
     * The machine is not one of the actor's.
     */
    public static function notYours(): self
    {
        return new self('machine_not_yours', __('machines.other_machine'), 'machine');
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
