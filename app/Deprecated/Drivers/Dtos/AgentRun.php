<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Dtos;

use Spatie\LaravelData\Dto;

/**
 * What a driver's container runs as: the account it runs on (by the name of that account's folder of credentials),
 * the agent whose home folder it keeps, and the session whose skills and scratch it holds.
 *
 * @deprecated
 */
final class AgentRun extends Dto
{
    public function __construct(
        public readonly string $account,
        public readonly string $agent,
        public readonly string $session,
    ) {}
}
