<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Domains\DomainObjectResolver;
use App\Engine\Drivers\Contracts\AgentRunner;
use App\Engine\Drivers\Contracts\AgentRunnerProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Finds the place an agent runs other than the journal's containers; none for an agent the containers run.
 */
final readonly class AgentRunnerResolver
{
    public function __construct(
        private DomainObjectResolver $objects,
    ) {}

    /**
     * The place that claims the agent; none when the journal's containers run it.
     *
     * @param  string  $actorId
     * @return Option<AgentRunner>
     */
    public function claimingRunnerOf(string $actorId): Option
    {
        foreach ($this->runners() as $runner) {
            if ($runner->claims($actorId)) {
                return new Some($runner);
            }
        }

        return None::create();
    }

    /**
     * Every place to run agents the enabled domains offer.
     *
     * @return list<AgentRunner>
     */
    private function runners(): array
    {
        return $this->objects->objectsOf(AgentRunnerProvider::class, self::runnersOf(...));
    }

    /**
     * The domain's places to run agents.
     *
     * @param  AgentRunnerProvider  $domain
     * @return list<class-string<AgentRunner>>
     */
    private static function runnersOf(AgentRunnerProvider $domain): array
    {
        return $domain->agentRunners();
    }
}
