<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use InvalidArgumentException;

/**
 * Text that is not valid Markdown for a document: bad encoding or a code block never closed.
 *
 * @deprecated
 */
final class MarkdownInvalid extends InvalidArgumentException implements CommandRefusal
{
    public static function encoding(): self
    {
        return new self('The text is not valid UTF-8; save it as UTF-8 and send it again.');
    }

    public static function unclosedCodeBlock(int $line): self
    {
        return new self("The code block opened on line {$line} is never closed; close it with the same marker.");
    }
}
