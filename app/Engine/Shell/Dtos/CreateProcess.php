<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\ShellCall;
use App\Engine\Records\Attributes\ExternalId;

/**
 * The shell command a process runs and the tool call it answers.
 */
final class CreateProcess extends JournalDto
{
    public function __construct(
        #[ExternalId('the agent program')]
        public readonly string $toolCallId,
        public readonly string $command,
    ) {}

    /**
     * The values of the call.
     */
    public static function of(ShellCall $call): self
    {
        return self::from(['toolCallId' => $call->toolCallId, 'command' => $call->command]);
    }
}
