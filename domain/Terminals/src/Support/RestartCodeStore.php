<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Terminals\Exceptions\RestartRefused;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * Gives a terminal the code it starts again with, so its owner does not allow the same terminal twice. A code is for one
 * chat, works once and runs out; the journal keeps only its digest.
 */
final readonly class RestartCodeStore
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * A new code for the terminal of the chat, in the place of an earlier one.
     */
    public function give(string $terminalChatId): string
    {
        $code = TerminalSecret::issue();
        $endsAt = now()->addMinutes(TerminalChat::CONTINUE_MINUTES);
        $digest = TerminalSecret::digestOf($code);

        $this->database->table('terminal_restart_codes')->upsert([
            'terminal_chat_id' => $terminalChatId,
            'digest' => $digest,
            'expires_at' => $endsAt,
        ], ['terminal_chat_id'], ['digest', 'expires_at']);

        return $code;
    }

    /**
     * Takes a valid grant for this chat, or clears it when the terminal asks its owner for approval.
     *
     * @param  string  $terminalChatId
     * @param  Option<string>  $restartDigest
     * @return bool whether the terminal may continue without asking
     *
     * @throws RestartRefused
     */
    public function take(string $terminalChatId, Option $restartDigest = new None()): bool
    {
        $grant = $this->grantOf($terminalChatId);

        if ($restartDigest->isEmpty()) {
            $grant->delete();

            return false;
        }

        $taken = $grant->where('digest', $restartDigest->get())->where('expires_at', '>', now())->delete();

        if ($taken !== 1) {
            throw RestartRefused::wrongCode();
        }

        return true;
    }

    /**
     * The grant that belongs to this chat.
     */
    private function grantOf(string $terminalChatId): Builder
    {
        return $this->database->table('terminal_restart_codes')->where('terminal_chat_id', $terminalChatId);
    }
}
