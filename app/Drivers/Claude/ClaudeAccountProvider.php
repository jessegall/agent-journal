<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\EscapeRemover;
use App\Engine\Drivers\Accounts\Data\AccountSignInData;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\DriverMarkData;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Claude's logins: a pasted setup token, or its own login, whose authorize address gives a code to paste back.
 */
final readonly class ClaudeAccountProvider extends AccountProvider
{
    /**
     * The value Claude accounts are stored under.
     */
    public const string KEY = 'claude';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function label(): string
    {
        return 'Claude';
    }

    #[Override]
    public function mark(): DriverMarkData
    {
        return DriverMarkData::inBrandColours($this->label(), '/images/drivers/claude-code.svg');
    }

    #[Override]
    public function drivers(): array
    {
        return [
            StreamJsonDriver::class,
            PrintDriver::class,
            TerminalDriver::class,
        ];
    }

    #[Override]
    public function toolLabels(): array
    {
        return [
            'Bash' => 'Ran a command',
            'Read' => 'Read a file',
            'Edit' => 'Changed a file',
            'MultiEdit' => 'Changed a file',
            'Write' => 'Wrote a file',
            'Grep' => 'Searched the files',
            'Glob' => 'Searched the files',
            'WebFetch' => 'Read a web page',
            'WebSearch' => 'Searched the web',
            'Task' => 'Started a subagent',
            'Agent' => 'Started a subagent',
            'ToolSearch' => 'Loaded tools',
        ];
    }

    #[Override]
    public function hookProtocol(): string
    {
        return HookProtocol::class;
    }

    #[Override]
    public function resourceFolder(): string
    {
        return __DIR__.'/resources';
    }

    #[Override]
    public function terminalFolder(): string
    {
        return resource_path('terminal-programs/claude');
    }

    #[Override]
    public function sharedTerminalFiles(): array
    {
        return [
            'claude-context-usage.jq' => 'context-usage.jq',
        ];
    }

    #[Override]
    public function agentDriver(): string
    {
        return StreamJsonDriver::class;
    }

    #[Override]
    public function terminalDriver(): string
    {
        return TerminalDriver::class;
    }

    #[Override]
    public function models(): array
    {
        return Model::cases();
    }

    #[Override]
    public function efforts(): array
    {
        return Effort::cases();
    }

    #[Override]
    public function cheapestModel(): DriverModel
    {
        return Model::Haiku;
    }

    #[Override]
    public function lowestEffort(): DriverEffort
    {
        return Effort::Low;
    }

    #[Override]
    public function signIns(): array
    {
        return [
            AccountSignInData::byLogin('Sign in with Claude', "Sign in on Claude's site, then paste the code it gives you."),
            AccountSignInData::bySecret('Setup token', 'Run claude setup-token on a machine where you use Claude and paste the token it prints.', 'Subscription', 'Setup token'),
        ];
    }

    /**
     * Claude's login file holds its tokens only, so it never names whoever signed in.
     */
    #[Override]
    public function accountNameIn(string $login): Option
    {
        return None::create();
    }

    /**
     * Claude's login reads the pasted code from its terminal, so the code, then Enter, is fed to it once the reply file
     * holds it.
     */
    #[Override]
    public function loginCommand(): array
    {
        $reply = self::LOGIN_CODE_FILE;
        $input = '/tmp/journal-sign-in-input';
        $feed = "until [ -s {$reply} ]; do sleep 1; done; cat {$reply}; printf '\\r'; sleep 60";

        return [
            'sh',
            '-c',
            "mkfifo {$input}; { {$feed}; } > {$input} & exec script -qfec 'claude auth login --claudeai' /dev/null < {$input}",
        ];
    }

    #[Override]
    public function takesLoginCode(): bool
    {
        return true;
    }

    #[Override]
    public function loginChallengeIn(string $output): Option
    {
        $plain = EscapeRemover::plainTextOf($output);
        $isFound = preg_match('~https://claude\.ai/oauth/authorize\?[^\s\x07]+~', $plain, $match) === 1;

        if (! $isFound) {
            return None::create();
        }

        return new Some(new LoginChallengeData($match[0], None::create()));
    }

    #[Override]
    public function loginFile(): string
    {
        return '.credentials.json';
    }

    #[Override]
    public function loginFileContentsFor(string $secret): string
    {
        return json_encode([
            'claudeAiOauth' => [
                'accessToken' => $secret,
                'refreshToken' => null,
                'scopes' => [
                    'user:inference',
                ],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    #[Override]
    public function sessionsPathInContainer(): string
    {
        return '/home/agent/.claude/projects';
    }

    #[Override]
    public function loginFilePathInContainer(): string
    {
        return '/home/agent/.claude/.credentials.json';
    }
}
