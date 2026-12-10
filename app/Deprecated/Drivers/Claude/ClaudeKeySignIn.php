<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\PastedSignIn;
use App\Deprecated\Drivers\Dtos\SignInCard;
use App\Deprecated\Drivers\Claude\ClaudeDriver;

/**
 * Signs in with an Anthropic API key, which Claude Code reads from its environment: the key is kept beside empty
 * credentials, and each run exports it.
 *
 * @deprecated
 */
final readonly class ClaudeKeySignIn implements PastedSignIn
{
    public function method(): SignInMethod
    {
        return SignInMethod::ApiKey;
    }

    public function card(): SignInCard
    {
        return new SignInCard(
            'API key',
            'Paste a key from the Anthropic Console.',
            'Billed to the API key, apart from any subscription.',
            'In the Anthropic Console, open API keys and create a key. Copy it right away: the Console shows it only once.',
        );
    }

    public function loginFilesOf(string $secret): array
    {
        return [
            ClaudeDriver::CREDENTIALS_FILE => '{}',
            ClaudeDriver::API_KEY_FILE => $secret,
        ];
    }
}
