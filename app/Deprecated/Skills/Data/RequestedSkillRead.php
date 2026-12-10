<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Data;

use Spatie\LaravelData\Data;

/**
 * What asking a session to read skills answers: the keys it is now asked to read.
 *
 * @deprecated
 */
final class RequestedSkillRead extends Data
{
    /**
     * @param  list<string>  $skillKeys
     */
    public function __construct(public readonly array $skillKeys) {}
}
