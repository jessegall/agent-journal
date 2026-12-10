<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\PastedSignIn;
use App\Deprecated\Drivers\Dtos\SignInCard;
use App\Deprecated\Drivers\Claude\ClaudeDriver;

/**
 * Signs in with a setup token the owner made with claude setup-token, written as Claude Code's credentials.
 *
 * @deprecated
 */
final readonly class ClaudeTokenSignIn implements PastedSignIn
{
    /**
     * A setup token's expiry as Claude Code reads it: none.
     */
    private const int NEVER_EXPIRES = 4102444800000;

    public function method(): SignInMethod
    {
        return SignInMethod::ProviderToken;
    }

    public function card(): SignInCard
    {
        return new SignInCard(
            'Setup token',
            'Paste a token made with claude setup-token. Suits a server.',
            'Your Claude subscription pays for what agents use.',
            'On a machine where you are signed in to Claude Code, run claude setup-token in a terminal and copy the token it prints.',
        );
    }

    public function loginFilesOf(string $secret): array
    {
        return [ClaudeDriver::CREDENTIALS_FILE => json_encode([
            'claudeAiOauth' => [
                'accessToken' => $secret,
                'refreshToken' => null,
                'expiresAt' => self::NEVER_EXPIRES,
                'scopes' => ['user:inference'],
            ],
        ], JSON_THROW_ON_ERROR)];
    }
}
