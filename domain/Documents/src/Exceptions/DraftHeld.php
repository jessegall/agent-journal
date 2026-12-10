<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A draft that cannot be opened: someone else holds this document's draft, or the editor holds a draft elsewhere.
 *
 * @deprecated
 */
final class DraftHeld extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function byOther(string $holder): self
    {
        return new self("{$holder} holds the draft of this document; try again once it is closed.");
    }

    public static function elsewhere(int $documentNumber): self
    {
        return new self("You hold the draft of doc {$documentNumber}; close it before opening another document.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
