<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Agents\Enums\AccessType;

/**
 * Something other than the Gate that answers whether an access is held.
 */
interface AccessHolder
{
    public function allows(AccessType $access): bool;
}
