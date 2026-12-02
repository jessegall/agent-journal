<?php

declare(strict_types=1);

namespace App\Agents\Values;

use Carbon\CarbonImmutable;

/**
 * Where a page of a parent's branch goes on: just after the job made at this moment with this id.
 */
final readonly class SubagentPosition
{
    public function __construct(public CarbonImmutable $createdAt, public string $jobId) {}

    /**
     * The position before every job, where a branch's first page starts.
     */
    public static function start(): self
    {
        return new self(CarbonImmutable::createFromTimestamp(0), '');
    }
}
