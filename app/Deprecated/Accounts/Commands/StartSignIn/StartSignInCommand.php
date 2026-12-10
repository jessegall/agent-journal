<?php

declare(strict_types=1);

namespace App\Deprecated\Accounts\Commands\StartSignIn;

use App\Deprecated\Accounts\AccountCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Bus\Contracts\ReceiptCommand;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * The owner starts signing a new account of the driver in by the method; the answer is the sign-in.
 *
 * @extends AccountCommand<RecordIdentity>
 *
 * @deprecated
 */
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
