<?php

declare(strict_types=1);

namespace App\Engine\Actors\Contracts;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;

/**
 * The program an actor runs on, from the enabled domain that keeps its driver.
 */
interface ActorProgramReader
{
    /**
     * The provider of the actor's program; none for an actor that runs no program, such as a user.
     *
     * @param  Actor  $actor
     * @return Option<AccountProvider>
     */
    public function providerOf(Actor $actor): Option;

    /**
     * The provider of the actor's program when its driver works in its container, where the journal reads its project's
     * files; none for an agent on the user's machine, whose files stay there, or an actor that runs no program.
     *
     * @param  Actor  $actor
     * @return Option<AccountProvider>
     */
    public function containerProviderOf(Actor $actor): Option;
}
