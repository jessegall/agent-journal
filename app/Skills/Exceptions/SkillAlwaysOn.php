<?php

declare(strict_types=1);

namespace App\Skills\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\Skills\Dtos\SkillKey;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * The journal's own skill is given to every agent: it cannot be switched off or taken from a profile.
 *
 * @deprecated
 */
final class SkillAlwaysOn extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function for(SkillKey $key): self
    {
        return new self(
            "The skill {$key->key} is always on: every agent needs it, so it cannot be switched off or taken away.",
        );
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
