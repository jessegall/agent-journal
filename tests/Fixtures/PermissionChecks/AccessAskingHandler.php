<?php

declare(strict_types=1);

namespace Tests\Fixtures\PermissionChecks;

use App\Agents\Enums\AccessType;

/**
 * Asks the caller's access of something other than the Gate: the check a policy should make.
 */
final readonly class AccessAskingHandler
{
    public function __construct(private AccessHolder $holder) {}

    public function canEdit(): bool
    {
        return $this->holder->allows(AccessType::Update);
    }
}
