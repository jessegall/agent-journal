<?php

declare(strict_types=1);

namespace App\Skills\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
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
