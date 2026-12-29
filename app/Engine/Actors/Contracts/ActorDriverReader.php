<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Actors;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The driver an actor runs on, from the enabled domain that keeps its driver.
 */
#[Scoped]
#[Bind(Actors\ActorDriverReader::class)]
interface ActorDriverReader
{
    /**
     * The driver the actor runs on; none for an actor without a driver.
     *
     * @param  Actor  $actor
     * @return Option<class-string<Driver>>
     */
    public function driverOf(Actor $actor): Option;

    /**
     * Whether the actor's driver works in its agent container.
     */
    public function worksInAgentContainer(Actor $actor): bool;

    /**
     * The provider of the actor's driver; none for an actor that runs no driver, such as a user.
     *
     * @param  Actor  $actor
     * @return Option<AccountProvider>
     */
    public function providerOf(Actor $actor): Option;

    /**
     * The provider of the actor's driver when its driver works in its container, where the journal reads its project's
     * files; none for an agent on the user's machine, whose files stay there, or an actor that runs no driver.
     *
     * @param  Actor  $actor
     * @return Option<AccountProvider>
     */
    public function containerProviderOf(Actor $actor): Option;
}
