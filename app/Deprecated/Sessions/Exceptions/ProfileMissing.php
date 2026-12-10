<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A profile key with no profile, or a profile with no activated revision: no start can read it.
 *
 * @deprecated
 */
final class ProfileMissing extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<ProfileMissing>
     */
    use ThrowsLater;

    public static function for(StartProfileKey $key): self
    {
        return new self("There is no profile {$key}.");
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::ProfilesUnavailable;
    }

    protected function status(): int
    {
        return 404;
    }
}
