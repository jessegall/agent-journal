<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\Skills\Exceptions\MarkdownInvalid;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * @deprecated
 */
final class DraftMarkdownInvalid extends RuntimeException implements CodedRefusal, CommandRefusal
{
    /**
     * @param  list<int>  $lines
     */
    public static function onLines(array $lines): self
    {
        return new self('Fix the Markdown on lines '.implode(', ', $lines).' before publishing.');
    }

    public static function fromBody(MarkdownInvalid $issue): self
    {
        return new self($issue->getMessage(), previous: $issue);
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
