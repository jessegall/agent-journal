<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Claude\Dto\ClaudeAccountStatus;
use App\Drivers\EscapeRemover;
use App\Engine\Drivers\Accounts\Data\AccountSignInData;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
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

    /**
     * The file Claude's login command writes its status output to, in the login folder.
     */
    private const string SETUP_TOKEN_COMMAND = 'claude setup-token';

    private const string STATUS_FILE = 'account-status.json';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function label(): string
    {
        return __('core.drivers.claude.account.label');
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
            'Bash' => __('core.drivers.claude.account.tool_labels.bash'),
            'Read' => __('core.drivers.claude.account.tool_labels.read'),
            'Edit' => __('core.drivers.claude.account.tool_labels.edit'),
            'MultiEdit' => __('core.drivers.claude.account.tool_labels.multi_edit'),
            'Write' => __('core.drivers.claude.account.tool_labels.write'),
            'Grep' => __('core.drivers.claude.account.tool_labels.grep'),
            'Glob' => __('core.drivers.claude.account.tool_labels.glob'),
            'WebFetch' => __('core.drivers.claude.account.tool_labels.web_fetch'),
            'WebSearch' => __('core.drivers.claude.account.tool_labels.web_search'),
            'Task' => __('core.drivers.claude.account.tool_labels.subagent'),
            'Agent' => __('core.drivers.claude.account.tool_labels.agent'),
            'ToolSearch' => __('core.drivers.claude.account.tool_labels.tool_search'),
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
            AccountSignInData::byLogin(__('core.drivers.claude.account.sign_ins.title.sign_in_with'), __('core.drivers.claude.account.sign_ins.line.sign_in_on')),
            AccountSignInData::bySecret(__('core.drivers.claude.account.sign_ins.title.setup_token'), __('core.drivers.claude.account.sign_ins.line.run_claude_setup'), 'Subscription', __('core.drivers.claude.account.sign_ins.secret_label'), $this->setupTokenSteps(), new Some(self::SETUP_TOKEN_COMMAND)),
        ];
    }

    /**
     * What the user does to get a setup token, in order.
     *
     * @return list<string>
     */
    private function setupTokenSteps(): array
    {
        return [
            __('core.drivers.claude.account.setup_token_steps.open_terminal'),
            __('core.drivers.claude.account.setup_token_steps.run_command'),
            __('core.drivers.claude.account.setup_token_steps.sign_in'),
            __('core.drivers.claude.account.setup_token_steps.paste_token'),
        ];
    }

    #[Override]
    public function accountNameIn(string $login): Option
    {
        $status = ClaudeAccountStatus::from(json_decode($login, true));

        return Option::fromValue($status->email);
    }

    #[Override]
    public function accountNameFile(): string
    {
        return self::STATUS_FILE;
    }

    #[Override]
    public function loginCommand(): array
    {
        $reply = self::LOGIN_CODE_FILE;
        $input = '/tmp/journal-sign-in-input';
        $feed = "until [ -s {$reply} ]; do sleep 1; done; cat {$reply}; printf '\\r'; sleep 60";

        $status = $this->loginFolder().'/'.self::STATUS_FILE;
        $login = "script -qfec 'claude auth login --claudeai' /dev/null < {$input}";

        return [
            'sh',
            '-c',
            "mkfifo {$input}; { {$feed}; } > {$input} & {$login}; claude auth status > {$status}",
        ];
    }

    #[Override]
    public function takesLoginCode(): bool
    {
        return true;
    }

    #[Override]
    public function skipPermissionsFlag(): string
    {
        return '--dangerously-skip-permissions';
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
    public function refusesCodeIn(string $output): bool
    {
        return str_contains(EscapeRemover::plainTextOf($output), "That code wasn't accepted");
    }

    #[Override]
    public function loginFile(): string
    {
        return '.credentials.json';
    }

    #[Override]
    public function skillFolders(): array
    {
        return [
            '.claude/skills',
        ];
    }

    #[Override]
    public function instructionFiles(): InstructionFileFormat
    {
        return InstructionFileFormat::from([
            'files' => [
                'CLAUDE.md',
                '.claude/CLAUDE.md',
            ],
            'readsEveryFile' => true,
            'importPrefix' => new Some('@'),
            'importDepth' => 4,
            'maxBytes' => None::create(),
        ]);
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
