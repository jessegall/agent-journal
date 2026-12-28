<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use Domain\Terminals\Commands\RequestTerminalChatContinuation\RequestTerminalChatContinuationCommand;
use SensitiveParameterValue;

/**
 * The request that records a new continuation and the secret that is returned to the terminal.
 */
final readonly class IssuedContinuation
{
    public function __construct(
        public RequestTerminalChatContinuationCommand $command,
        public SensitiveParameterValue $secret,
    ) {}
}
