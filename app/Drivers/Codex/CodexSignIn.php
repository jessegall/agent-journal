<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Accounts\Enums\SignInMethod;
use App\Drivers\Contracts\ContainerSignIn;
use App\Drivers\Dtos\SignInCard;
use App\Drivers\Dtos\SignInChallenge;

/**
 * Signs in with ChatGPT: Codex's device login prints the address of OpenAI's page and a one-time code to enter there,
 * and writes its login once the user approved it.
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
        $hasAddress = preg_match('~https://auth\.openai\.com/codex/device\S*~', $plain, $address) === 1;
        $hasCode = preg_match('/\b[A-Z0-9]{4}-[A-Z0-9]{4,5}\b/', $plain, $code) === 1;

        if ($this->hasDeviceChallenge($hasAddress, $hasCode)) {
            return new SignInChallenge($address[0], $code[0]);
        }

        return null;
    }

    public function takesCode(): bool
    {
        return false;
    }

    private function hasDeviceChallenge(bool $hasAddress, bool $hasCode): bool
    {
        return $hasAddress && $hasCode;
    }
}
