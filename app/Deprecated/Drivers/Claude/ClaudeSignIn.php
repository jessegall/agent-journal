<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Claude;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\ContainerSignIn;
use App\Deprecated\Drivers\Dtos\SignInCard;
use App\Deprecated\Drivers\Dtos\SignInChallenge;

/**
 * Signs in with Claude: Claude Code's own login prints the address of Claude's sign-in page and takes back the code
 * that page gives, which reaches it through the answer file under a terminal of its own.
 *
 * @deprecated
 */
final readonly class ClaudeSignIn implements ContainerSignIn
{
    public function method(): SignInMethod
    {
        return SignInMethod::OAuth;
    }

    public function card(): SignInCard
    {
        return new SignInCard(
            'Sign in with Claude',
            "Sign in on Claude's site, then paste the code it gives you.",
            'Your Claude subscription pays for what agents use.',
        );
    }

    /**
     * Claude's login reads the pasted code from its terminal: the code, then Enter, goes in once the answer file holds
     * it, and the login is the container's own process, so the container ends when the login does.
     */
    public function command(): array
    {
        $reply = self::REPLY_FILE;
        $input = '/tmp/journal-sign-in-input';
        $feed = "until [ -s {$reply} ]; do sleep 1; done; cat {$reply}; printf '\\r'; sleep 60";

        return [
            'sh',
            '-c',
            "mkfifo {$input}; { {$feed}; } > {$input} & exec script -qfec 'claude auth login --claudeai' /dev/null < {$input}",
        ];
    }

    public function configFolder(): string
    {
        return '/home/agent/.claude';
    }

    public function challengeFrom(string $output): SignInChallenge|null
    {
        $hasAuthorizeUrl = preg_match('~https://claude\.ai/oauth/authorize\?[^\s\x1b\x07]+~', $output, $match) === 1;

        if (! $hasAuthorizeUrl) {
            return null;
        }

        return new SignInChallenge($match[0]);
    }

    public function takesCode(): bool
    {
        return true;
    }
}
