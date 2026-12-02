<?php

declare(strict_types=1);

namespace App\Agents\Values;

use Spatie\LaravelData\Data;

/**
 * The direct children's jobs a parent's wait still waits on.
 */
final class SubagentWaitMembers extends Data
{
    /**
     * @param  list<string>  $jobIds
     */
    public function __construct(public readonly array $jobIds) {}
}
