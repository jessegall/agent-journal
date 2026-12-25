<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a process came from: a command in the shell of an agent, one its driver moved to the background, one an agent
 * started with the tool for it, or work of the journal itself.
 */
enum ProcessSource: string
{
    use ComparesSelf;

    case Shell = 'shell';
    case Moved = 'moved';
    case Tool = 'tool';
    case Journal = 'journal';

    /**
     * The sources of the processes that get a place in the line.
     */
    public const array IN_LINE = [self::Tool, self::Journal];

    /**
     * Whether the process runs beside the work of its agent, which does not wait for it.
     */
    public function isInBackground(): bool
    {
        return $this->isNot(self::Shell);
    }
}
