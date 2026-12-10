<?php

declare(strict_types=1);

namespace Domain\Documents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * @deprecated
 */
final class UploadChunkConflict extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function atPosition(): self
    {
        return new self('Different text is already stored at this chunk index.');
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
