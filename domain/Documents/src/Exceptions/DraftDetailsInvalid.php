<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A draft's new title or abstract is empty, runs over more than one line or is longer than a document allows.
 *
 * @deprecated
 */
final class DraftDetailsInvalid extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function for(string $field, int $characterLimit): self
    {
        return new self("Give the {$field} as one line of at most {$characterLimit} characters.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
