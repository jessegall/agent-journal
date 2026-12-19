<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverSource;
use App\Engine\Actors\Contracts\ActorDriverSourceProvider;
use App\Engine\Domains\Contracts\DomainObjectResolver;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * The program an actor runs on, from the enabled domain that keeps its driver.
 */
final readonly class ActorProgramReader implements Contracts\ActorProgramReader
{
    public function __construct(
        private DomainObjectResolver $objects,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function providerOf(Actor $actor): Option
    {
        return $this->driverOf($actor)->map($this->providers->ofDriver(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containerProviderOf(Actor $actor): Option
    {
        return $this->driverOf($actor)->filter(self::worksInAgentContainer(...))->map($this->providers->ofDriver(...));
    }

    /**
     * The driver of the actor's program; none for an actor that runs no program.
     *
     * @param  Actor  $actor
     * @return Option<class-string<Driver>>
     */
    private function driverOf(Actor $actor): Option
    {
        foreach ($this->sources() as $source) {
            foreach ($source->driverOf($actor) as $driver) {
                return new Some($driver);
            }
        }

        return None::create();
    }

    /**
     * Whether the driver's agent works in its container.
     *
     * @param  class-string<Driver>  $driver
     * @return bool
     */
    private static function worksInAgentContainer(string $driver): bool
    {
        return $driver::worksInAgentContainer();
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
