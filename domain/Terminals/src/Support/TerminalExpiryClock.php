<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Cache\Repository;

/**
 * Gives runs their return interval again when the Journal missed its scheduled presence checks.
 */
final readonly class TerminalExpiryClock
{
    private const string LAST_CHECK = 'terminals.presence.last-check';

    private const string GRACE_STARTED = 'terminals.presence.grace-started';

    private const int CHECK_GAP_SECONDS = 120;

    public function __construct(private Repository $cache) {}

    /**
     * Records the time of this check, keeping a new return interval after a gap.
     */
    public function tick(): void
    {
        $time = now()->getTimestamp();
        $previous = Option::fromValue($this->cache->get(self::LAST_CHECK));

        foreach ($previous as $at) {
            if (is_int($at) && $time - $at > self::CHECK_GAP_SECONDS) {
                $this->cache->forever(self::GRACE_STARTED, $time);
            }
        }

        $this->cache->forever(self::LAST_CHECK, $time);
    }

    /**
     * Whether enough time has passed since the most recent missed check.
     */
    public function mayExpire(bool $onMachine): bool
    {
        $grace = $onMachine ? TerminalChat::MACHINE_RETURN_DAYS * 86400 : TerminalChat::RETURN_MINUTES * 60;
        $deadline = now()->getTimestamp() - $grace;
        $started = Option::fromValue($this->cache->get(self::GRACE_STARTED));

        return $started->filter(static fn (mixed $at): bool => is_int($at) && $at > $deadline)->isEmpty();
    }
}
