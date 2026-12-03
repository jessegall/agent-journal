<?php

declare(strict_types=1);

namespace App\Http\Loaders\Profiles;

use App\Accounts\Data\SignInReceiptData;
use App\Accounts\Data\SignInReceiptInput;
use App\Accounts\Queries\SignInReceiptQuery;

/**
 * What became of the owner's own sign-in start under a request key: the receipt is read for the sign-in this caller
 * started, so another's key says nothing.
 */
final readonly class SignInReceiptLoader
{
    public function __construct(private SignInReceiptQuery $receipts) {}

    public function __invoke(SignInReceiptInput $input): SignInReceiptData
    {
        return $this->receipts->of($input);
    }
}
