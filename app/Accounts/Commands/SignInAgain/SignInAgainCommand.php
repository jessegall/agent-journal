<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SignInAgain;

use App\Accounts\AccountCommand;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Contracts\ReceiptCommand;
use App\Support\Data\RecordIdentity;

/**
 * The owner signs a saved account in again by the method it was signed in with; the answer is the sign-in.
 *
 * @extends AccountCommand<RecordIdentity>
 */
#[HandledBy(SignInAgainHandler::class)]
#[Authorize(AccountPolicy::class, AccessType::Edit)]
final readonly class SignInAgainCommand extends AccountCommand implements ReceiptCommand
{
    public function __construct(public string $accountId) {}

    /**
     * The receipt is for the account it signs in again.
     */
    public static function receiptKeyFor(string $accountId): string
    {
        return "again:{$accountId}";
    }

    public function receiptKey(): string
    {
        return self::receiptKeyFor($this->accountId);
    }
}
