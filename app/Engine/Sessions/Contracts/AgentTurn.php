<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Options\Option;

/**
 * A job on the turns queue that runs a turn of an agent.
 */
interface AgentTurn
{
    /**
     * The agent whose turn it runs; none when what it goes on with is gone.
     *
     * @return Option<string>
     */
    public function turnActorId(): Option;
}
