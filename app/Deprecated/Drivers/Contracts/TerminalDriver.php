<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Contracts;

use App\Deprecated\Drivers\Contracts\AgentDriver;
/**
 * A driver whose sessions start in a terminal on a host machine: the journal never starts or changes one itself.
 *
 * @deprecated
 */
interface TerminalDriver extends AgentDriver
{
    /**
     * The command that runs the driver on the host machine, such as claude: it names the driver on the wire, as in
     * journal claude.
     */
    public function hostCommand(): string;

    /**
     * The model preselected for a new native session in the terminal.
     */
    public function defaultModel(): string;
}
