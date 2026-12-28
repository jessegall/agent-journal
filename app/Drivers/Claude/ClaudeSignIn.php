<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Claude\Dto\ClaudeLogin;
use App\Drivers\EscapeRemover;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Providers\ProviderSignIn;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use SensitiveParameter;

/**
 * How a user signs in to Claude.
 */
final readonly class ClaudeSignIn extends ProviderSignIn
{
    /**
     * The long-lived token claude setup-token prints once its sign-in is done.
     */
    private const string SETUP_TOKEN_PATTERN = '~sk-ant-oat01-[A-Za-z0-9_-]+~';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function company(): string
    {
        return __('core.drivers.claude.account.company');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function opensPage(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accountNameIn(string $login): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginCommand(): array
    {
        $reply = self::LOGIN_CODE_FILE;
        $input = '/tmp/journal-sign-in-input';
        $feed = "until [ -s {$reply} ]; do sleep 1; done; cat {$reply}; sleep 1; printf '\\r'; sleep 60";

        $login = "script -qfec 'stty cols 1000; claude setup-token' /dev/null < {$input}";

        return ['sh', '-c', "mkfifo {$input}; { {$feed}; } > {$input} & {$login}"];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function takesCode(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function challengeIn(string $output): Option
    {
        $plain = EscapeRemover::plainTextOf($output);
        $isFound = preg_match('~https://claude\.ai/oauth/authorize\?[^\s\x07]+~', $plain, $match) === 1;

        if (! $isFound) {
            return None::create();
        }

        return new Some(LoginChallengeData::new($match[0]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusesCodeIn(string $output): bool
    {
        return str_contains(EscapeRemover::plainTextOf($output), "That code wasn't accepted");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginFile(): string
    {
        return '.credentials.json';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginOf(string $output, Option $writtenLogin = new None()): Option
    {
        $plain = EscapeRemover::plainTextOf($output);
        $isFound = preg_match(self::SETUP_TOKEN_PATTERN, $plain, $match) === 1;

        if (! $isFound) {
            return None::create();
        }

        return new Some(self::loginFileWith($match[0]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function worksOnOtherMachines(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     *
     * A login that can be renewed holds a token of a few hours, which is no setup token.
     */
    #[Override]
    public function setupTokenIn(#[SensitiveParameter] string $login): Option
    {
        $signIn = ClaudeLogin::from(json_decode($login, true));

        return $signIn->accessToken()
            ->filter(self::isSetupToken(...))
            ->filterNot(static fn (): bool => $signIn->isRenewable());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginFilePathInContainer(): string
    {
        return '/home/agent/.claude/.credentials.json';
    }

    /**
     * Whether the whole text is one setup token.
     */
    private static function isSetupToken(#[SensitiveParameter] string $text): bool
    {
        return preg_match(self::SETUP_TOKEN_PATTERN, $text, $match) === 1 && $match[0] === $text;
    }

    /**
     * The text of the login file that holds the token.
     */
    private static function loginFileWith(string $token): string
    {
        return json_encode([
            'claudeAiOauth' => [
                'accessToken' => $token,
                'refreshToken' => null,
                'scopes' => ['user:inference'],
            ],
        ], JSON_THROW_ON_ERROR);
    }
}
