<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use Generator;
use Spatie\LaravelData\Data;

/**
 * @method Generator<int, Action, mixed, mixed> run(Data $input)
 */
abstract class Routine
{
    final public static function execute(object $action): Action
    {
        return new Action($action);
    }
}
