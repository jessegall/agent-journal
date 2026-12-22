<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

/**
 * What a queued check of a linked folder waits for.
 */
enum CheckWait: string
{
    /**
     * No computer that holds the folder is connected.
     */
    case Computer = 'no-computer';

    /**
     * The computer is asked for the files.
     */
    case Files = 'files-asked';
}
