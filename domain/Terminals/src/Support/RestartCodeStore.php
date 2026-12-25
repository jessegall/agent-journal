<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Domain\Terminals\Exceptions\RestartRefused;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Cache\Repository;

/**
 * Gives a terminal the code it starts again with, so its owner does not allow the same terminal twice. A code is for one
 * chat, works once and runs out; the journal keeps only its digest.
 */
final readonly class RestartCodeStore
{
    public function __construct(private Repository $cache) {}

    /**
     * A new code for the terminal of the chat, in the place of an earlier one.
     */
    public function give(string $terminalChatId): string
    {
        $code = bin2hex(random_bytes(32));
        $endsAt = now()->addMinutes(TerminalChat::CONTINUE_MINUTES);

        $this->cache->put(self::keyOf($terminalChatId), hash('sha256', $code), $endsAt);

        return $code;
    }

    /**
     * Refuses a code that was not given to the terminal of the chat, ran out or was used.
     *
     * @param  string  $terminalChatId
     * @param  string  $code
     *
     * @throws RestartRefused
     */
    public function assertGiven(string $terminalChatId, string $code): void
    {
        $isGiven = Option::fromValue($this->cache->get(self::keyOf($terminalChatId)))
            ->filter(static fn (string $digest): bool => hash_equals($digest, hash('sha256', $code)))
            ->isDefined();

        if (! $isGiven) {
            throw RestartRefused::wrongCode();
        }
    }

    /**
     * Forgets the code of the chat, once its terminal used it.
     */
    public function forget(string $terminalChatId): void
    {
        $this->cache->forget(self::keyOf($terminalChatId));
    }

    /**
     * The cache key of the chat's code.
     */
    private static function keyOf(string $terminalChatId): string
    {
        return "terminal-restart-code:{$terminalChatId}";
    }
}
