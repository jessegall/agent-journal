<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Actions\ActionApprovalGrant;
use Domain\Integrations\Actions\ReadActionsGrant;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Support\Str;
use Tests\Support\EngineTestCase;

/**
 * Agents whose profile offers them actions of a service.
 *
 * @phpstan-require-extends EngineTestCase
 */
#[RequiresOptionalDomain(ProfilesDomain::class)]
trait OffersActions
{
    use SeedsProfiles;

    /**
     * Puts the agent on a new profile that lets it read without asking and prepare what is asked for.
     *
     * @param  Actor  $agent
     * @param  list<string>  $reads
     * @param  list<string>  $prepares
     * @param  array<string, mixed>  $access
     * @return string
     */
    protected function offer(Actor $agent, array $reads = [], array $prepares = [], array $access = []): string
    {
        $grants = [
            ReadActionsGrant::KEY => $reads,
            ActionApprovalGrant::KEY => $prepares,
        ];

        return $this->asActor($this->newActor(), function () use ($agent, $access, $grants): string {
            $profile = $this->profile([
                'name' => Str::random(8),
                'access' => [
                    ...$access,
                    'grants' => $grants,
                ],
            ]);

            $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

            return $profile->id;
        });
    }
}
