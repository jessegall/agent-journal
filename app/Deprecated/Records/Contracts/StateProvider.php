<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Contracts;

use App\Deprecated\States\AgentState;

/**
 * A domain that puts its own states on an agent's stack, such as a domain's own work state. Its Domain class
 * implements this beside Domain and lists every state it registers; the domain foundation registers them when Core
 * builds the state types.
 *
 * @deprecated
 */
interface StateProvider
{
    /**
     * Every agent state class of the domain, such as [WorkOnTasksState::class]; each names its own type.
     *
     * @return list<class-string<AgentState>>
     */
    public function states(): array;
}
