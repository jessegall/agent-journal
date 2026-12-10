<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Exceptions;

use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * @deprecated
 */
final class SkillMissing extends RuntimeException implements CodedRefusal
{
    public static function for(SkillKey $key): self
    {
        return new self("There is no skill {$key}.");
    }

    public static function forNumber(int $number): self
    {
        return new self("There is no skill {$number}.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }
}
