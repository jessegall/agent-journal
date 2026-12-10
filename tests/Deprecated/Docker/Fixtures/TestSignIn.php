<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker\Fixtures;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\PastedSignIn;
use App\Deprecated\Drivers\Dtos\SignInCard;
use Tests\Deprecated\Docker\Fixtures\TestDriver;

/**
 * The test driver's one sign-in: the pasted secret is its login file as it is.
 */
final readonly class TestSignIn implements PastedSignIn
{
    public function method(): SignInMethod
    {
        return SignInMethod::ProviderToken;
    }

    public function card(): SignInCard
    {
        return new SignInCard('Test login', 'Paste the test login.', 'Nothing is billed.');
    }

    public function loginFilesOf(string $secret): array
    {
        return [basename(TestDriver::CREDENTIALS_FILE) => $secret];
    }
}
