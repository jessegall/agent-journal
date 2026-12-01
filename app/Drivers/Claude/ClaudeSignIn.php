<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Accounts\Enums\SignInMethod;
use App\Drivers\Contracts\ContainerSignIn;
use App\Values\SignInCard;
use App\Values\SignInChallenge;

/**
 * Signs in with Claude: Claude Code's own login prints the address of Claude's sign-in page and takes back the code
 * that page gives, which reaches it through the answer file under a terminal of its own.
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
            null,
        );
    }

    public function command(): array
    {
        $answer = self::ANSWER_FILE;

        return [
            'sh',
            '-c',
            "{ until [ -s {$answer} ]; do sleep 1; done; cat {$answer}; sleep 600; }"
                .' | script -qfec "claude auth login --claudeai" /dev/null',
        ];
    }

    public function configFolder(): string
    {
        return '/home/agent/.claude';
    }

    public function challengeFrom(string $output): SignInChallenge|null
    {
        if (preg_match('~https://claude\.ai/oauth/authorize\?[^\s\x1b\x07]+~', $output, $match) !== 1) {
            return null;
        }

        return new SignInChallenge($match[0], null);
    }

    public function takesCode(): bool
    {
        return true;
    }
}
