<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Integrations\Dto\ContainerCaller;
use Domain\Integrations\Dto\TransferSlot;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Lock;

/**
 * Gives each transfer of Git a slot, so agents that fetch or push much never hold every request the journal can serve.
 */
final readonly class TransferSlotKeeper
{
    /**
     * The key of the setting with how many transfers a main agent and its subagents have at once.
     */
    public const string PER_AGENT = 'integrations.transfers_per_agent';

    public const int PER_AGENT_DEFAULT = 12;

    /**
     * The key of the setting with how many transfers all agents have at once together.
     */
    public const string TOGETHER = 'integrations.transfers_together';

    /**
     * Half of the requests the web server of the journal serves at once.
     */
    public const int TOGETHER_DEFAULT = 16;

    /**
     * What counts how often every slot was cleared; the slots from before are held by nobody any more.
     */
    private const string ROUND = 'integrations.git.slot-round';

    public function __construct(
        private CacheManager $cache,
        private Settings $settings,
        private AgentsApi $agents,
    ) {}

    /**
     * A slot for a transfer of the caller; none while its agent with the other agents of the same main agent, or all
     * agents together, have as many as they may. The journal's own read always gets one, as an agent would start from old
     * code without it.
     *
     * @param  ContainerCaller  $caller
     * @return Option<TransferSlot>
     */
    public function slotFor(ContainerCaller $caller): Option
    {
        if ($caller->isJournal) {
            return new Some(new TransferSlot([]));
        }

        $mainId = $this->mainActorIdOf($caller->actorId);

        foreach ($this->freeAmong("agent.{$mainId}", $this->settings->numberOf(self::PER_AGENT)) as $ofAgent) {
            foreach ($this->freeAmong('together', $this->settings->numberOf(self::TOGETHER)) as $ofAll) {
                return new Some(new TransferSlot([$ofAgent, $ofAll]));
            }

            $ofAgent->release();
        }

        return new None();
    }

    /**
     * Frees every slot, as the transfers that held them ended with the web server.
     */
    public function clear(): void
    {
        $this->cache->increment(self::ROUND);
    }

    /**
     * The main agent above the agent, or the agent itself when no other started it.
     */
    private function mainActorIdOf(string $actorId): string
    {
        return $this->agents->findFirst(AgentFilters::above($actorId)->withoutSubagents())
            ->map(static fn (AgentContract $agent): string => $agent->actorId)
            ->getOrElse($actorId);
    }

    /**
     * The first of the numbered slots that nobody holds, now held; none when all are.
     *
     * @param  string  $name
     * @param  int  $count
     * @return Option<Lock>
     */
    private function freeAmong(string $name, int $count): Option
    {
        $round = (int) $this->cache->get(self::ROUND, 0);

        for ($number = 1; $number <= $count; $number++) {
            $lock = $this->cache->lock("integrations.git.slot.{$round}.{$name}.{$number}", TransferSlot::SECONDS);

            if ($lock instanceof Lock && $lock->get() === true) {
                return new Some($lock);
            }
        }

        return new None();
    }
}
