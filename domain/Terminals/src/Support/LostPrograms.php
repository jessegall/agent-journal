<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * Distinguishes a program that is gone from one that sleeps: its chat is quiet while another program of its machine
 * gives signs.
 */
final readonly class LostPrograms
{
    public function __construct(private TerminalExpiryClock $clock, private MachinePresence $presence) {}

    /**
     * Whether a newer program proves that this run was lost in a machine restart.
     */
    public function wasRestarted(string $chatId, string $witnessId): bool
    {
        $chat = TerminalChat::query()->findOrFail($chatId);

        foreach (TerminalChat::query()->whereKey($witnessId)->with('driverRun')->option() as $witness) {
            if (! $chat->is_connected || ! $witness->is_connected || $chat->owner_id !== $witness->owner_id) {
                return false;
            }

            foreach ($chat->machine_mark as $mark) {
                foreach ($chat->machine_start as $start) {
                    return $witness->machine_mark->filter(static fn (string $other): bool => $other === $mark)->isDefined()
                        && $witness->machine_start->filter(static fn (string $other): bool => $other !== $start)->isDefined()
                        && $chat->connected_until->lessThan($witness->driverRun->created_at->copy()->addMinutes(TerminalChat::QUIET_MINUTES));
                }
            }
        }

        return false;
    }

    /**
     * Whether the program of the chat is lost now.
     */
    public function isLost(TerminalChatResource $chat): bool
    {
        return $this->secondsUntilLost($chat)
            ->filter(static fn (int $seconds): bool => $seconds === 0)
            ->isDefined();
    }

    /**
     * The seconds until the program of the chat counts as lost, 0 when it does now; none when nothing shows it is. A
     * machine that just came back gives every program there the time for one sign.
     *
     * @param  TerminalChatResource  $chat
     * @return Option<int>
     */
    public function secondsUntilLost(TerminalChatResource $chat): Option
    {
        if (! $chat->isConnected || $chat->connectedUntil->isFuture()) {
            return new None();
        }

        if (! $this->clock->hasWatchedFor(TerminalChat::SIGN_SECONDS)) {
            return new None();
        }

        // A program in a turn may only be slow, and one that began none may still be preparing its folder.
        return TerminalChat::query()->whereKey($chat->id)->outlivedAt(now())->option()
            ->filter(static fn (TerminalChat $outlived): bool => $outlived->isBetweenTurns())
            ->flatMap(static fn (TerminalChat $outlived): Option => $outlived->machine_mark)
            ->flatMap($this->presence->secondsSinceBack(...))
            ->map(static fn (int $seconds): int => max(0, TerminalChat::SIGN_SECONDS - $seconds));
    }
}
