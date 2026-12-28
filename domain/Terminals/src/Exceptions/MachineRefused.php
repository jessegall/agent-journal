<?php

declare(strict_types=1);

namespace Domain\Terminals\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Terminals\Data\MachineRoomData;

/**
 * A request from or about a machine that the journal cannot accept.
 */
final class MachineRefused extends DomainRefusal
{
    /**
     * The named machine is not connected under this user's ownership.
     */
    public static function unknown(): self
    {
        return new self('machine_missing', __('terminals.machines.missing'), 'machine');
    }

    /**
     * The actor's chat includes someone whose work does not belong to this user.
     */
    public static function sharedChat(): self
    {
        return new self('machine_shared_chat', __('terminals.machines.shared_chat'), 'machine');
    }

    /**
     * The machine is offline or has two workers.
     */
    public static function unavailable(): self
    {
        return new self('machine_unavailable', __('terminals.machines.unavailable'), 'machine');
    }

    /**
     * The named machine is full or short of memory.
     */
    public static function withoutRoom(string $name, MachineRoomData $room): self
    {
        if ($room->freePlaces() === 0) {
            $message = __('terminals.machines.full', [
                'machine' => $name,
                'agents' => $room->agents,
                'limit' => $room->agentsAtOnce,
            ]);

            return new self('machine_full', $message, 'machine');
        }

        $message = __('terminals.machines.memory_short', [
            'machine' => $name,
            'memory' => $room->freeMemory(),
        ]);

        return new self('machine_memory_short', $message, 'machine');
    }

    /**
     * The journal holds no account of this driver that signs in on another machine.
     */
    public static function accountMissing(string $driver): self
    {
        $message = __('terminals.machines.account_missing', ['driver' => $driver]);

        return new self('machine_account_missing', $message, 'machine');
    }

    /**
     * None of the user's connected machines can take another agent with this driver.
     */
    public static function noRoom(string $rooms): self
    {
        $message = __('terminals.machines.no_room', ['rooms' => $rooms]);

        return new self('machine_no_room', $message, 'machine');
    }

    /**
     * Whether another eligible machine may succeed after a race for a place.
     */
    public function mayTryAnotherMachine(): bool
    {
        return in_array($this->refusal, ['machine_full', 'machine_memory_short', 'machine_unavailable', 'machine_missing'], true);
    }

    /**
     * No project owned by the user can supply the files for this run.
     */
    public static function projectMissing(): self
    {
        return new self('machine_project_missing', __('terminals.machines.project_missing'), 'machine');
    }

    /**
     * The terminal that holds the latest source files is away.
     */
    public static function sourceOffline(): self
    {
        return new self('machine_source_offline', __('terminals.machines.source_offline'), 'machine');
    }

    /**
     * The run already has a move or is closing.
     */
    public static function cannotMove(): self
    {
        return new self('machine_cannot_move', __('terminals.machines.cannot_move'), 'machine');
    }

    /**
     * The current move needs an instruction from the owner.
     */
    public static function moveNeedsUser(): self
    {
        return new self('machine_move_needs_user', __('terminals.machines.move_needs_user'), 'machine');
    }

    /**
     * The worker's key did not match a connected machine.
     */
    public static function keyRefused(): self
    {
        return new self('key_refused', __('terminals.machines.key_refused'));
    }

    /**
     * The same refusal for an unknown, expired or used line.
     */
    public static function lineExpired(): self
    {
        return new self('line_expired', __('terminals.machines.line_expired'), 'code');
    }

    /**
     * The owner has another connected machine with this name.
     */
    public static function nameTaken(): self
    {
        return new self('name_taken', __('terminals.machines.name_taken'), 'name');
    }
}
