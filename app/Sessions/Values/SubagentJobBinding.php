<?php

declare(strict_types=1);

namespace App\Sessions\Values;

/**
 * The delegated job a session is started for, bound before the session is first saved: the job, and the parent's
 * session that issued it, to which the session is attributed.
 */
final readonly class SubagentJobBinding
{
    public function __construct(public string $jobId, public string $issuingSessionId) {}
}
