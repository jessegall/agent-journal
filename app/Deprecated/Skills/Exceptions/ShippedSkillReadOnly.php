<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * @deprecated
 */
final class ShippedSkillReadOnly extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function for(string $key): self
    {
        return new self(
            "The skill {$key} ships with the journal and cannot be edited; copy it to a user- key and edit the copy.",
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Forbidden;
    }
}
