<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * An agent's dispatch setting the owner cannot set as asked: native subagents need journal subagents first.
 *
 * @deprecated
 */
final class DispatchSettingRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    public static function journalRequired(): self
    {
        return new self("Let this agent dispatch subagents first: its driver's own subagents need that.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
