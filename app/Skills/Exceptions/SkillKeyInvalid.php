<?php

declare(strict_types=1);

namespace App\Skills\Exceptions;

use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use InvalidArgumentException;

/**
 * @deprecated
 */
final class SkillKeyInvalid extends InvalidArgumentException implements CodedRefusal
{
    public static function for(string $text): self
    {
        return new self(
            sprintf(
                'A skill key is 1 to 64 lowercase letters and digits in words joined by single hyphens, such as journal-plans; "%s" is not.',
                $text,
            ),
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }
}
