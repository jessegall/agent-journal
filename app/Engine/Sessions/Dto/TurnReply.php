<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Dto;

/**
 * The reply an agent's turn ended with, and the run the turn worked in.
 */
final readonly class TurnReply
{
    public function __construct(public RunOrigin $origin, public string $text) {}
}
