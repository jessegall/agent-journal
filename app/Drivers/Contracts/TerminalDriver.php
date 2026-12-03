<?php

declare(strict_types=1);

namespace App\Drivers\Contracts;

/**
 * A driver whose sessions start in a terminal on a host machine: the journal never starts or changes one itself.
 */
interface TerminalDriver extends AgentDriver {}
