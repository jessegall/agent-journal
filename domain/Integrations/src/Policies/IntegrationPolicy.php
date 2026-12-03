<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Access\Contracts\OwnerPolicy;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Who may connect and disconnect accounts: only the owner holds the accesses, so the grants decide.
 */
final readonly class IntegrationPolicy implements OwnerPolicy
{
    public static function model(): string
    {
        return IntegrationAccount::class;
    }
}
