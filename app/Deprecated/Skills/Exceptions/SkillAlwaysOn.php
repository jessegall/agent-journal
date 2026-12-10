<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\States\Engine\Enums\RefusalCode;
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
