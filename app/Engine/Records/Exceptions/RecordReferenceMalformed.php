<?php

declare(strict_types=1);

namespace App\Engine\Records\Exceptions;

use InvalidArgumentException;

/**
 * A text that does not write a record as type:id.
 */
final class RecordReferenceMalformed extends InvalidArgumentException
{
    private function __construct(public readonly string $text)
    {
        parent::__construct("\"{$text}\" does not name a record as type:id.");
    }

    /**
     * Refuses text that does not name a record as type and id.
     */
    public static function for(string $text): self
    {
        return new self($text);
    }
}
