<?php

declare(strict_types=1);

namespace App\Agents\Data;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * Where a page of a parent's branch goes on: just after the job made at this moment with this id.
 */
final class SubagentPosition extends Dto
{
    public function __construct(public readonly CarbonImmutable $createdAt, public readonly string $jobId) {}

    /**
     * The position before every job, where a branch's first page starts.
     */
    public static function start(): self
    {
        return new self(CarbonImmutable::createFromTimestamp(0), '');
    }
}
