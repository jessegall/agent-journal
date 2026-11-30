<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Connections\Contracts\IntegrationEvent;
use App\Connections\Integrations\Enums\CandidateStatus;

/**
 * The grant of an exchange moved on: staged, verified, attached or handed to cleanup, after the change was saved.
 */
final readonly class IntegrationCandidateChanged implements ConnectionEvent, IntegrationEvent
{
    public function __construct(public string $candidateId, public CandidateStatus $status) {}
}
