<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\States\Data\StackTarget;

interface AgentStackCommand
{
    /**
     * The agent stack the command works on.
     */
    public function target(): StackTarget;
}
