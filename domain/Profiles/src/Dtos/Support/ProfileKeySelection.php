<?php

declare(strict_types=1);

namespace Domain\Profiles\Dtos\Support;

use App\Deprecated\Sessions\Support\StartProfileKey;

/**
 * The profile a caller asks for, by its key.
 *
 * @deprecated
 */
final readonly class ProfileKeySelection
{
    public function __construct(public StartProfileKey $profile) {}
}
