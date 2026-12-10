<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use LogicException;

/**
 * An excerpt id that names no revision and line, so no excerpt can be opened from it.
 *
 * @deprecated
 */
final class PublicationLocationUnknown extends LogicException
{
    public static function for(string $id): self
    {
        return new self("The passage id {$id} names no revision and line of a published text.");
    }
}
