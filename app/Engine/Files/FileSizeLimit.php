<?php

declare(strict_types=1);

namespace App\Engine\Files;

/**
 * How large a file is at most that someone adds to a message or a text.
 */
final class FileSizeLimit
{
    public const int MEGABYTES = 20;

    public const int BYTE_LIMIT = self::MEGABYTES * 1024 * 1024;

    /**
     * The limit as a rule of a request, which counts in kilobytes.
     */
    public const string MAX_RULE = 'max:'.(self::MEGABYTES * 1024);
}
