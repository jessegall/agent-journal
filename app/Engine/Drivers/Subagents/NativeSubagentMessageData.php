<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Subagents;

use App\Engine\Data\JournalData;

/**
 * A message between an agent and a native child of it, the child by the key of its reports.
 */
final class NativeSubagentMessageData extends JournalData
{
    /**
     * @param  string  $key  the key of the child, the same as at its start and stop
     * @param  bool  $isByChild  whether the child wrote it rather than its agent
     * @param  string  $words
     */
    public function __construct(
        public readonly string $key,
        public readonly bool $isByChild,
        public readonly string $words,
    ) {}
}
