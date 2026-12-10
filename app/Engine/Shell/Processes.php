<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Shell\Models\Process;
use PhpOption\Option;

/**
 * Reads the shell commands agents ran.
 */
final readonly class Processes
{
    /**
     * The process of one shell tool call of a run.
     *
     * @return Option<Process>
     */
    public function findByToolCall(string $runId, string $toolCallId): Option
    {
        $process = Process::query()->withToolCall($runId, $toolCallId)->first();

        return Option::fromValue($process);
    }
}
