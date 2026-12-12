<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a document is refused.
 */
final class DocumentRefused extends DomainRefusal
{
    /**
     * The refusal for a document's title that is empty or too long.
     */
    public static function invalidTitle(string $value): self
    {
        return new self('document.invalid_title', "A document's title holds 1 to 200 characters, not \"{$value}\".", 'title');
    }

    /**
     * The refusal for moving a document that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('document.ended', "Document {$number} has ended; it cannot move to {$status}.");
    }
}
