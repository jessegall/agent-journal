<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\SignInAgain;

use App\Deprecated\Accounts\AccountCommand;
use App\Deprecated\Bus\Contracts\ReceiptCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * The owner signs a saved account in again by the method it was signed in with; the answer is the sign-in.
 *
 * @extends AccountCommand<RecordIdentity>
 *
 * @deprecated
 */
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
