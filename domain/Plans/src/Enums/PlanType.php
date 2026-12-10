<?php

declare(strict_types=1);

namespace Domain\Plans\Enums;

/**
 * What a plan is for, shown as the icon on its card.
 *
 * @deprecated
 */
enum PlanType: string
{
    case Build = 'build';
    case Fix = 'fix';
    case Research = 'research';
    case Cleanup = 'cleanup';
}
