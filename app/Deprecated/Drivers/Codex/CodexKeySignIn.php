<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Codex;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\PastedSignIn;
use App\Deprecated\Drivers\Dtos\SignInCard;
use App\Deprecated\Drivers\Codex\CodexDriver;

/**
 * Signs in with an OpenAI API key, written as the login Codex reads.
 *
 * @deprecated
 */
final readonly class CodexKeySignIn implements PastedSignIn
{
    public function method(): SignInMethod
    {
        return SignInMethod::ApiKey;
    }

    public function card(): SignInCard
    {
        return new SignInCard(
            'API key',
            'Paste a key from the OpenAI platform.',
            'Billed to the API key by what agents use.',
            'On the OpenAI platform, open API keys and create a secret key.',
        );
    }

    public function loginFilesOf(string $secret): array
    {
        return [CodexDriver::CREDENTIALS_FILE => json_encode(['OPENAI_API_KEY' => $secret], JSON_THROW_ON_ERROR)];
    }
}
