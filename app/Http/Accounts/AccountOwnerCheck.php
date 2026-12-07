<?php

declare(strict_types=1);

namespace App\Http\Accounts;

use App\Access\Contracts\VisibilityCheck;
use App\Accounts\Models\Account;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Shows the Accounts page and its actions to an actor granted the account read, which only the owner holds.
 */
final readonly class AccountOwnerCheck implements VisibilityCheck
{
    public function __construct(private Gate $authorizer) {}

    public function allows(Actor $actor): bool
    {
        return $this->authorizer->allows(AccessType::Read->ability(), Account::class);
    }
}
