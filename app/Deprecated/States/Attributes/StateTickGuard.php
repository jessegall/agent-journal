<?php

declare(strict_types=1);

namespace App\Deprecated\States\Attributes;

use App\Deprecated\States\Contracts\Work\WorkOccurrenceGuard;
use Attribute;

/**
 * Marks a state that ticks, about once a second, with the guard that checks its work is still live, so a tick of
 * finished work commits nothing.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class StateTickGuard
{
    /**
     * @param  class-string<WorkOccurrenceGuard>  $guard
     */
    public function __construct(public string $guard) {}
}
