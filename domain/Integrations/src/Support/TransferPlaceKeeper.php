<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Integrations\Dto\TransferPlace;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Lock;

/**
 * Gives each transfer of Git a place, so agents that fetch or push much never hold every request the journal can serve.
 */
final readonly class TransferPlaceKeeper
{
    /**
     * The key of the setting with how many transfers one agent has at once.
     */
    public const string PER_AGENT = 'integrations.transfers_per_agent';

    public const int PER_AGENT_DEFAULT = 4;

    /**
     * The key of the setting with how many transfers all agents have at once together.
     */
    public const string TOGETHER = 'integrations.transfers_together';

    /**
     * Half of the requests the web server of the journal serves at once.
     */
    public const int TOGETHER_DEFAULT = 16;

    public function __construct(private CacheManager $cache, private Settings $settings) {}

    /**
     * A place for a transfer of the agent; none while the agent, or all of them together, have as many as they may.
     *
     * @param  string  $agentId
     * @return Option<TransferPlace>
     */
    public function placeFor(string $agentId): Option
    {
        foreach ($this->freeAmong("agent.{$agentId}", $this->settings->numberOf(self::PER_AGENT)) as $ofAgent) {
            foreach ($this->freeAmong('together', $this->settings->numberOf(self::TOGETHER)) as $ofAll) {
                return new Some(new TransferPlace([$ofAgent, $ofAll]));
            }

            $ofAgent->release();
        }

        return new None();
    }

    /**
     * The first of the numbered places that nobody holds, now held; none when all are.
     *
     * @param  string  $name
     * @param  int  $count
     * @return Option<Lock>
     */
    private function freeAmong(string $name, int $count): Option
    {
        for ($number = 1; $number <= $count; $number++) {
            $lock = $this->cache->lock("integrations.git.place.{$name}.{$number}", TransferPlace::SECONDS);

            if ($lock instanceof Lock && $lock->get() === true) {
                return new Some($lock);
            }
        }

        return new None();
    }
}
