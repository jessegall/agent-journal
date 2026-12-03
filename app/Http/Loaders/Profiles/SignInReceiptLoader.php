<?php

declare(strict_types=1);

namespace App\Http\Loaders\Profiles;

use App\Accounts\Data\SignInReceiptData;
use App\Accounts\Lookups\SignInReceiptLookup;
use App\Profiles\Data\SignInReceiptInput;

/**
 * What became of the owner's own sign-in start under a request key: the receipt is read for the sign-in this caller
 * started, so another's key says nothing.
 */
final readonly class SignInReceiptLoader
{
    public function __construct(private SignInReceiptLookup $receipts) {}

    public function __invoke(SignInReceiptInput $input): SignInReceiptData
    {
        return $this->receipts->of($input);
    }
}
