<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a call's argument for a text that became an Option turns into: a blank string is left out, or is new None()
 * where a later argument keeps its place, and a text that always has something in it goes into new Some().
 */
enum ArgumentChange
{
    use ComparesSelf;
    case Dropped;
    case ReplacedByNone;
    case WrappedInSome;
}
