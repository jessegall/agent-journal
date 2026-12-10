<?php

declare(strict_types=1);

namespace Tests\Fixtures\Installation;

use App\Deprecated\Http\Contracts\InstalledVersion;

/**
 * An installed version that is always the same.
 */
final readonly class FixedVersion implements InstalledVersion
{
    public function label(): string
    {
        return '6.0.0';
    }
}
