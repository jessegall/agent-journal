<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Accounts\Data\EligibleAccountData;
use App\Models\Accounts\Account;
use App\Profiles\Enums\ModelTier;
use App\Values\DriverFamily;

/**
 * How an account becomes a choice of a start form; kept out of the exported Data class.
 */
final readonly class EligibleAccountFactory
{
    /**
     * The account as a start offers it; a new agent on it runs its own model and effort, else its driver's general ones.
     */
    public static function of(Account $account, bool $isDefault, DriverFamily $family): EligibleAccountData
    {
        return new EligibleAccountData(
            $account->id,
            $account->label,
            $account->start_unavailable_reason,
            $account->start_unavailable_reason?->sentence(),
            $account->expires_at?->toIso8601String(),
            $account->sign_in_generation,
            $isDefault,
            $account->is_start_default,
            $account->start_model ?? $family->modelAt(ModelTier::General),
            $account->start_effort ?? $family->defaultEffort,
        );
    }
}
