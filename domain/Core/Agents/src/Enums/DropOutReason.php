<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

/**
 * Why an agent dropped out in the middle of its work.
 */
enum DropOutReason: string
{
    case TurnCutOff = 'turn_cut_off';
}
