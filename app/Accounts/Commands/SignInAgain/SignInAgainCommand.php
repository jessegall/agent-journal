<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SignInAgain;

use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\TargetedCommand;
use App\Support\Command;

/**
 * The owner signs a saved account in again by the method it was signed in with; the answer is the sign-in.
 *
 * @extends Command<string>
 */
#[Authorize(AccountPolicy::class, AccessType::Edit)]
final readonly class SignInAgainCommand extends Command implements TargetedCommand
{
    public function __construct(public string $accountId) {}

    /**
     * The receipt is for the account it signs in again.
     */
    public static function targetOf(string $accountId): string
    {
        return "again:{$accountId}";
    }

    public function receiptTarget(): string
    {
        return self::targetOf($this->accountId);
    }
}
