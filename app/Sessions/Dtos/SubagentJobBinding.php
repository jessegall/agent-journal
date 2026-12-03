<?php

declare(strict_types=1);

namespace App\Sessions\Dtos;

use Spatie\LaravelData\Dto;

/**
 * The delegated job a session is started for, bound before the session is first saved: the job, and the parent's
 * session that issued it, to which the session is attributed.
 */
final class SubagentJobBinding extends Dto
{
    public function __construct(public readonly string $jobId, public readonly string $issuingSessionId) {}
}
