<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Codex;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\ContainerSignIn;
use App\Deprecated\Drivers\Dtos\SignInCard;
use App\Deprecated\Drivers\Dtos\SignInChallenge;

/**
 * Signs in with ChatGPT: Codex's device login prints the address of OpenAI's page and a one-time code to enter there,
 * and writes its login once the user approved it.
 *
 * @deprecated
 */
final readonly class CodexSignIn implements ContainerSignIn
{
    public function method(): SignInMethod
    {
        return SignInMethod::OAuth;
    }

    public function card(): SignInCard
    {
        return new SignInCard(
            'Sign in with ChatGPT',
            "Enter a short code on OpenAI's site. The rest happens by itself.",
            'Your ChatGPT subscription pays for what agents use.',
        );
    }

    public function command(): array
    {
        return [
            'codex',
            'login',
            '--device-auth',
        ];
    }

    public function configFolder(): string
    {
        return '/home/agent/.codex';
    }

    public function challengeFrom(string $output): SignInChallenge|null
    {
        $plain = (string) preg_replace('/\x1b\[[0-9;]*m/', '', $output);
        preg_match('~https://auth\.openai\.com/codex/device\S*~', $plain, $addresses);
        preg_match('/\b[A-Z0-9]{4}-[A-Z0-9]{4,5}\b/', $plain, $codes);
        $address = $addresses[0] ?? null;
        $code = $codes[0] ?? null;

        if ($this->hasDeviceChallenge($address, $code)) {
            return new SignInChallenge($address, $code);
        }

        return null;
    }

    public function takesCode(): bool
    {
        return false;
    }

    /**
     * @phpstan-assert-if-true !=null $address
     * @phpstan-assert-if-true !=null $code
     */
    private function hasDeviceChallenge(string|null $address = null, string|null $code = null): bool
    {
        return $address !== null && $code !== null;
    }
}
