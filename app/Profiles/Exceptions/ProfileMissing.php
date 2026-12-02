<?php

declare(strict_types=1);

namespace App\Profiles\Exceptions;

use App\Bus\Contracts\CommandRefusal;
use App\Profiles\Data\ProfileKey;
use App\Sharing\Concerns\RendersRefusal;
use App\Sharing\Contracts\Refusals\CodedRefusal;
use App\States\Engine\Enums\RefusalCode;
use App\Support\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A profile key with no profile, or a profile with no activated revision: no start can read it.
 */
final class ProfileMissing extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<ProfileMissing>
     */
    use ThrowsLater;

    public static function for(ProfileKey $key): self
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
