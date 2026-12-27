<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Codex\Dto\CodexIdentity;
use App\Drivers\Codex\Dto\CodexLogin;
use App\Drivers\EscapeRemover;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Providers\ProviderSignIn;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * How a user signs in to Codex.
 */
final readonly class CodexSignIn extends ProviderSignIn
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function company(): string
    {
        return __('core.drivers.codex.account.company');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function opensPage(): bool
    {
        return false;
    }

    /**
     * The email in the identity token of Codex's login file.
     */
    #[Override]
    public function accountNameIn(string $login): Option
    {
        return CodexLogin::from(json_decode($login, true))->identityToken()->flatMap(self::emailOf(...));
    }

    /**
     * The email an identity token names; none for a token that names none.
     *
     * @param  string  $token
     * @return Option<string>
     */
    private static function emailOf(string $token): Option
    {
        return CodexIdentity::from(json_decode(self::payloadOf($token), true))->email;
    }

    /**
     * The decoded middle part of a JSON web token; an empty JSON object for anything else.
     */
    private static function payloadOf(string $token): string
    {
        $sections = explode('.', $token);
        $isWebToken = count($sections) === 3;

        if (! $isWebToken) {
            return '{}';
        }

        $decoded = base64_decode(strtr($sections[1], '-_', '+/'), true);

        $isJsonObject = is_string($decoded) && str_starts_with($decoded, '{');

        if ($isJsonObject) {
            return $decoded;
        }

        return '{}';
    }

    /**
     * Codex's device login needs no input.
     */
    #[Override]
    public function loginCommand(): array
    {
        return ['codex', 'login', '--device-auth'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takesCode(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusesCodeIn(string $output): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function challengeIn(string $output): Option
    {
        $plain = EscapeRemover::plainTextOf($output);
        $hasAddress = preg_match('~https://auth\.openai\.com/codex/device\S*~', $plain, $address) === 1;
        $hasCode = preg_match('/\b[A-Z0-9]{4}-[A-Z0-9]{4,5}\b/', $plain, $code) === 1;
        $isFound = $hasAddress && $hasCode;

        if (! $isFound) {
            return None::create();
        }

        $challenge = LoginChallengeData::new($address[0], $code[0]);

        return new Some($challenge);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginFile(): string
    {
        return 'auth.json';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginOf(string $output, Option $writtenLogin = new None()): Option
    {
        return $writtenLogin;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginFilePathInContainer(): string
    {
        return '/home/agent/.codex/auth.json';
    }
}
