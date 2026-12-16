<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverSource;
use App\Engine\Actors\Contracts\ActorDriverSourceProvider;
use App\Engine\Domains\DomainObjectResolver;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use PhpOption\None;
use PhpOption\Option;

/**
 * The program an actor runs on, from the enabled domain that keeps its driver.
 */
final readonly class ActorProgramReader
{
    public function __construct(
        private DomainObjectResolver $objects,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * The provider of the actor's program; none for an actor that runs no program, such as a user.
     *
     * @param  Actor  $actor
     * @return Option<AccountProvider>
     */
    public function providerOf(Actor $actor): Option
    {
        foreach ($this->sources() as $source) {
            foreach ($source->driverOf($actor) as $driver) {
                return $this->providers->ofAgentDriver($driver);
            }
        }

        return None::create();
    }

    /**
     * Every source of actor drivers the enabled domains offer.
     *
     * @return list<ActorDriverSource>
     */
    private function sources(): array
    {
        return $this->objects->objectsOf(ActorDriverSourceProvider::class, self::driversOf(...));
    }

    /**
     * The sources of actor drivers the domain offers.
     *
     * @param  ActorDriverSourceProvider  $domain
     * @return list<class-string<ActorDriverSource>>
     */
    private static function driversOf(ActorDriverSourceProvider $domain): array
    {
        return $domain->actorDriverSources();
    }
}
