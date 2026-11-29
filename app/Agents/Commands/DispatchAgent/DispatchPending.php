<?php

declare(strict_types=1);

namespace App\Agents\Commands\DispatchAgent;

/**
 * A helper asked for on another project, waiting for its owner: the request the owner approves or declines, and the
 * digest of exactly what was asked.
 */
final readonly class DispatchPending
{
    public function __construct(public string $requestId, public string $digest) {}
}
