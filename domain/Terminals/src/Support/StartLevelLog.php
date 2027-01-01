<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps the highest start level a program of each machine named lately, and which chats were held back for it.
 */
#[Scoped]
final readonly class StartLevelLog
{
    private const string KEY = 'terminals.start-level.';

    private const string HELD = 'terminals.start-held-back.';

    /**
     * A program asks every half minute at most while a start waits for its machine.
     */
    private const int KEPT_SECONDS = 120;

    public function __construct(private Repository $cache) {}

    /**
     * Notes the start level of a program of the machine. A lower one changes nothing while a higher one is kept, as an
     * old program may run beside a new one.
     */
    public function note(string $machineDigest, int $level): void
    {
        if ($this->levelOn($machineDigest)->filter(static fn (int $kept): bool => $kept > $level)->isEmpty()) {
            $this->cache->put(self::KEY.$machineDigest, $level, self::KEPT_SECONDS);
        }
    }

    /**
     * The start level of the programs of the machine; none when none asked lately.
     *
     * @param  string  $machineDigest
     * @return Option<int>
     */
    public function levelOn(string $machineDigest): Option
    {
        return Option::fromValue($this->cache->get(self::KEY.$machineDigest))
            ->map(static fn (mixed $level): int => (int) $level);
    }

    /**
     * Notes that the chat is held back, and says whether that was not noted lately.
     */
    public function isNewlyHeldBack(string $chatId): bool
    {
        return $this->cache->add(self::HELD.$chatId, true, self::KEPT_SECONDS);
    }
}
