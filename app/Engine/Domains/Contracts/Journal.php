<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

use App\Engine\Bus\Command;
use App\Engine\Dispatching\JournalWorker;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\DomainModel;
use App\Engine\States\ActorState;
use Laravel\Mcp\Server\Tool;

/**
 * The journal as a service: what the running domains hold, found by attribute or interface, so a domain uses what
 * others offer without naming them.
 */
interface Journal
{
    /**
     * The classes of the domains that run.
     *
     * @return ClassSelection<Domain>
     */
    public function domains(): ClassSelection;

    /**
     * The model of every record type.
     *
     * @return ClassSelection<DomainModel>
     */
    public function models(): ClassSelection;

    /**
     * The classes the domains add to others.
     *
     * @return ClassSelection<object>
     */
    public function extensions(): ClassSelection;

    /**
     * The commands of the domains.
     *
     * @return ClassSelection<Command>
     */
    public function commands(): ClassSelection;

    /**
     * The MCP tools of the domains.
     *
     * @return ClassSelection<Tool>
     */
    public function tools(): ClassSelection;

    /**
     * The states the domains put on the stacks of actors.
     *
     * @return ClassSelection<ActorState>
     */
    public function states(): ClassSelection;

    /**
     * The pages and child screens of the domains.
     *
     * @return ClassSelection<object>
     */
    public function pages(): ClassSelection;

    /**
     * The dispatchers the engine signals when work waits.
     *
     * @return ClassSelection<JournalWorker>
     */
    public function dispatchers(): ClassSelection;

    /**
     * All of these classes, for a read that may mean any of them.
     *
     * @return ClassSelection<object>
     */
    public function classes(): ClassSelection;
}
