<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Sessions\Data\ProfileStartPolicy;

/**
 * The image a session's container runs: the agent image AGENT_IMAGE names by its digest on a server, the local agent
 * image otherwise. The one place that names it.
 *
 * @deprecated
 */
final readonly class AgentImage
{
    private function __construct(public string $reference) {}

    public static function fromConfig(string $configured): self
    {
        return new self($configured === '' ? ProfileStartPolicy::DEFAULT_IMAGE : $configured);
    }
}
