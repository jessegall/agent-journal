<?php

declare(strict_types=1);

namespace App\Accounts\Commands\StartSignIn;

use App\Accounts\AccountCommand;
use App\Accounts\Enums\SignInMethod;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Contracts\ReceiptCommand;
use App\Drivers\DriverKey;
use App\Support\Data\RecordIdentity;

/**
 * The owner starts signing a new account of the driver in by the method; the answer is the sign-in.
 *
 * @extends AccountCommand<RecordIdentity>
 */
#[HandledBy(StartSignInHandler::class)]
#[Authorize(AccountPolicy::class, AccessType::Create)]
final readonly class StartSignInCommand extends AccountCommand implements ReceiptCommand
{
    public function __construct(public DriverKey $driver, public SignInMethod $method) {}

    /**
     * The receipt is for the driver whose new account it signs in.
     */
    public static function receiptKeyFor(string $driver): string
    {
        return "add:{$driver}";
    }

    public function receiptKey(): string
    {
        return self::receiptKeyFor($this->driver->key);
    }
}
