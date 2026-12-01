<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Hosts\Contracts\HostInstructionEvent;

/**
 * The facts of the host's answer to the instruction were let go once read, such as a credential a run printed.
 */
final readonly class HostInstructionAnswerForgotten implements ConnectionEvent, HostInstructionEvent
{
    public function __construct(public string $instructionId, public string|null $processId) {}
}
