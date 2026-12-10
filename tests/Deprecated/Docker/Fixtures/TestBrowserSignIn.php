<?php

declare(strict_types=1);

namespace Tests\Deprecated\Docker\Fixtures;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\ContainerSignIn;
use App\Deprecated\Drivers\Dtos\SignInCard;
use App\Deprecated\Drivers\Dtos\SignInChallenge;
use Tests\Deprecated\Docker\Fixtures\TestDriver;

/**
 * The test driver's browser sign-in: its login prints a sign-in page and a code, waits for the code the user pastes
 * back and saves it as the login.
 */
final readonly class TestBrowserSignIn implements ContainerSignIn
{
    public const string ADDRESS = 'https://sign-in.test/device';

    public const string CODE = 'TEST-CODE';

    private const string CONFIG_FOLDER = '/home/agent/test-driver-config';

    public function method(): SignInMethod
    {
        return SignInMethod::OAuth;
    }

    public function card(): SignInCard
    {
        return new SignInCard('Test sign-in', 'Open the test sign-in page.', 'Nothing is billed.');
    }

    public function command(): array
    {
        return [
            'sh',
            '-c',
            'echo "Open $1 and enter $2"; until [ -s "$3" ]; do sleep 0.2; done; cat "$3" > "$4"',
            'test-sign-in',
            self::ADDRESS,
            self::CODE,
            self::REPLY_FILE,
            self::CONFIG_FOLDER.'/'.basename(TestDriver::CREDENTIALS_FILE),
        ];
    }

    public function configFolder(): string
    {
        return self::CONFIG_FOLDER;
    }

    public function challengeFrom(string $output): SignInChallenge|null
    {
        $hasAddress = str_contains($output, self::ADDRESS);

        return $hasAddress ? new SignInChallenge(self::ADDRESS, self::CODE) : null;
    }

    public function takesCode(): bool
    {
        return true;
    }
}
