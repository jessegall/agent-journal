<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\Option;

/**
 * A place an agent runs other than the journal's containers, such as a terminal on the user's machine: it claims its
 * agents, and work for them is handed to it instead of starting a turn.
 */
interface AgentRunner
{
    /**
     * Whether the agent runs here.
     */
    public function claims(string $actorId): bool;

    /**
     * The agents of the list that run here.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function claimedAmong(array $actorIds): array;

    /**
     * The agents of the list whose work waits for a program that is gone, while a machine that can start it is there.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function aboutToStartAmong(array $actorIds): array;

    /**
     * Whether the journal may start its program again here when it drops out, which it may not in a user's own terminal.
     */
    public function canRestart(string $actorId): bool;

    /**
     * Whether a try to start it again could start a program now; a try that could not is not counted.
     */
    public function canRestartNow(string $actorId): bool;

    /**
     * Whether the place has the agent take up news now, so its chat shows a start until it does.
     */
    public function takesUp(string $actorId): bool;

    /**
     * Has the agent take up, in its own place, work that is held for it, and gives why its program could not be started
     * when it had to be.
     *
     * @param  AgentNotice  $notice
     * @return Option<DomainRefusal>
     */
    public function deliver(AgentNotice $notice): Option;

    /**
     * Ends the agent's program here, whose start did not come through in time, frees what it held and notifies whoever
     * waits for its work.
     */
    public function endLateStart(string $actorId, string $reason): void;
}
