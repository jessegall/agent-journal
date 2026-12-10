<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Enums;

/**
 * Where a module middleware runs: before the command's transaction opens, or inside it.
 *
 * @deprecated
 */
enum MiddlewareStage: string
{
    case BeforeTransaction = 'before_transaction';
    case InsideTransaction = 'inside_transaction';
}
