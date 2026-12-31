<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Turns;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Sessions\Contracts\SessionRunner;
use Domain\Core\Agents\Models\Agent;

/**
 * Reads whether the image of an agent still has to be built for its start.
 */
final readonly class MissingImageReader
{
    public function __construct(private SessionRunner $sessions) {}

    /**
     * The step of the image while it is not built yet; none once it is, or when its build is refused, which the start says
     * itself once its folder is there.
     *
     * @param  string  $actorId
     * @return list<StartStep>
     */
    public function stepsOf(string $actorId): array
    {
        $agent = Agent::query()->forActorId($actorId)->firstOrFail();

        try {
            $this->sessions->assertImageReady($agent, $agent->driver);

            return [];
        } catch (StartNotReady $refusal) {
            return [$refusal->step()];
        } catch (DomainRefusal $refusal) {
            report($refusal);

            return [];
        }
    }
}
