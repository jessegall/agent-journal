<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Enums;

/**
 * How the journal treats a child row made or deleted outside its parent: not looked at, written to a log, or refused.
 */
enum ChildChangeCheck: string
{
    case Off = 'off';
    case Record = 'record';
    case Enforce = 'enforce';
}
