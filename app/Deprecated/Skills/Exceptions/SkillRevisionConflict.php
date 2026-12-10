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
final class SkillRevisionConflict extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function latest(string $key, int $latest): self
    {
        return new self("The skill {$key} is at revision {$latest} now; read it and save against revision {$latest}.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
