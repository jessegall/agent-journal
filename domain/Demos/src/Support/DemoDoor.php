<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Authorization\RecordAuthorizer;
use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\UserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Demos\Contracts\DemoRunContract;
use Domain\Demos\Contracts\DemoRuns;
use Domain\Demos\Models\Demo;
use Illuminate\Contracts\Config\Repository;
use SensitiveParameter;

/**
 * Decides what the proxy of the demos may reach at an address.
 */
final readonly class DemoDoor
{
    public function __construct(
        private DemoRuns $runs,
        private DemoGrants $grants,
        private DemoSessionReader $sessions,
        private UserReader $users,
        private ActorResolver $actors,
        private RecordAuthorizer $authorizer,
        private Repository $config,
    ) {}

    /**
     * What stands at the address, for the holder of the grant when one is given.
     *
     * @param  string  $origin
     * @param  Option<string>  $secret
     * @return DemoRoute
     */
    public function routeAt(string $origin, #[SensitiveParameter] Option $secret = new None()): DemoRoute
    {
        $demo = DemoAddress::hostNameOf($origin)->flatMap($this->runs->findByHostName(...))
            ->filter(static fn (DemoRunContract $demo): bool => DemoAddress::originOf($demo->hostName) === $origin);

        foreach ($demo as $run) {
            return $this->routeOf($run, $secret);
        }

        return new DemoRoute();
    }

    /**
     * Whether the account still signed in with the session may look at the demo.
     */
    public function lets(string $demoId, string $actorId, #[SensitiveParameter] string $sessionId): bool
    {
        if (! $this->sessions->isSignedInAs($sessionId, $actorId) || $this->users->among([$actorId]) === []) {
            return false;
        }

        $actor = $this->actors->actorOf($actorId);

        return $this->authorizer->allows($actor, new Policy(Demo::class, Authorize::Read), $demoId);
    }

    /**
     * @param  DemoRunContract  $run
     * @param  Option<string>  $secret
     * @return DemoRoute
     */
    private function routeOf(DemoRunContract $run, #[SensitiveParameter] Option $secret = new None()): DemoRoute
    {
        $launch = rtrim((string) $this->config->get('app.url'), '/').route('demos.open', $run->slug, absolute: false);
        $cookies = [(string) $this->config->get('session.cookie')];

        $granted = $secret->flatMap($this->grants->find(...))->filter(fn (DemoGrant $grant): bool => $grant->demoId === $run->demoId
            && $grant->runNumber === $run->runNumber
            && $this->lets($grant->demoId, $grant->actorId, $grant->sessionId));

        if ($granted->isEmpty() || $run->socketPath->isEmpty()) {
            return new DemoRoute(new Some($launch), $cookies);
        }

        return new DemoRoute(
            new Some($launch),
            $cookies,
            $run->socketPath,
            new Some($run->demoId),
            new Some($run->runNumber),
        );
    }
}
