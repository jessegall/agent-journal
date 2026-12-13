<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Enums;

/**
 * The parts an agent's instructions stand in, in their order.
 */
enum InstructionSection: int
{
    case Journal = 1;
    case Domain = 2;
    case User = 3;
    case Brief = 4;
    case Project = 5;
}
