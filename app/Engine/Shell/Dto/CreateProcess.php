<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\ShellCall;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The shell command a process runs and the id the journal saved its tool request under.
 */
final class CreateProcess extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $toolCallId,
        public readonly string $command,
    ) {}

    /**
     * The values of the shell command the saved request asked to run.
     */
    public static function of(string $requestId, ShellCall $call): self
    {
        return self::from(['toolCallId' => $requestId, 'command' => $call->command]);
    }
}
