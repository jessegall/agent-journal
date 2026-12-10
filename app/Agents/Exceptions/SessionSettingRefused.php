<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A model or effort the session cannot take: the session is no longer the agent's live one, or its driver offers no
 * such setting.
 *
 * @deprecated
 */
final class SessionSettingRefused extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    public static function sessionEnded(string $sessionId): self
    {
        return new self("Session {$sessionId} is no longer this agent's running session.");
    }

    public static function notOffered(string $setting, string $value, string $driverName): self
    {
        return new self("{$driverName} offers no {$setting} {$value}.");
    }

    protected function status(): int
    {
        return 409;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::Conflict;
    }
}
