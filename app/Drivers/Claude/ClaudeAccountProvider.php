<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\Claude\Dto\ClaudeLogin;
use App\Drivers\EscapeRemover;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Dto\InstructionFileFormat;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Contracts\DriverEffort;
use App\Engine\Drivers\Contracts\DriverModel;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;
use SensitiveParameter;

/**
 * Claude's login: claude setup-token, whose authorize address gives a code to paste back and which prints the token
 * the login is written from.
 */
final readonly class ClaudeAccountProvider extends AccountProvider
{
    /**
     * The value Claude accounts are stored under.
     */
    public const string KEY = 'claude';

    /**
     * The sizes Claude Code itself offers, in tokens.
     */
    private const array COMPACT_WINDOWS = [400_000, 500_000, 600_000, 700_000, 800_000, 900_000, 1_000_000];

    /**
     * The long-lived token claude setup-token prints once its sign-in is done.
     */
    private const string SETUP_TOKEN_PATTERN = '~sk-ant-oat01-[A-Za-z0-9_-]+~';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __('core.drivers.claude.account.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(): DriverMarkData
    {
        return DriverMarkData::inBrandColours($this->label(), '/images/drivers/claude-code.svg');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function drivers(): array
    {
        return [
            StreamJsonDriver::class,
            PrintDriver::class,
            TerminalDriver::class,
            RelayDriver::class,
            NativeDriver::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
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
            'Task' => __('core.drivers.claude.account.tool_labels.started_agent'),
            'Agent' => __('core.drivers.claude.account.tool_labels.agent'),
            'SendMessage' => __('core.drivers.claude.account.tool_labels.send_message'),
            'ToolSearch' => __('core.drivers.claude.account.tool_labels.tool_search'),
            'AskUserQuestion' => __('core.drivers.claude.account.tool_labels.ask_user_question'),
            'ExitPlanMode' => __('core.drivers.claude.account.tool_labels.exit_plan_mode'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolsWithPublicDetail(): array
    {
        return ['WebSearch', 'WebFetch', 'ToolSearch', 'SendMessage'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hookProtocol(): string
    {
        return HookProtocol::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resourceFolder(): string
    {
        return __DIR__.'/resources';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function terminalFolder(): string
    {
        return resource_path('terminal-drivers/claude');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function homeCacheFolders(): array
    {
        return ['.claude'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openRunFolders(): array
    {
        return ['projects', 'skills', 'plugins', 'plans'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedTerminalFiles(): array
    {
        $folder = $this->resourceFolder();

        return [
            'claude-context-usage.jq' => "{$folder}/context-usage.jq",
            'claude-hook-facts.sh' => "{$folder}/hook-facts.sh",
            'claude-status-line.sh' => "{$folder}/status-line.sh",
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentDriver(): string
    {
        return StreamJsonDriver::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function terminalDriver(): string
    {
        return TerminalDriver::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function relayDriver(): string
    {
        return RelayDriver::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nativeDriver(): string
    {
        return NativeDriver::class;
    }

    /**
     * {@inheritDoc}
     *
     * Claude reports the whole name of a version, such as claude-opus-5-5, of which the journal names the family.
     */
    #[Override]
    public function modelReportedAs(string $reported): Option
    {
        return Option::fromValue(
            array_find(Model::cases(), static fn (Model $known): bool => str_contains($reported, $known->value)),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function models(): array
    {
        return Model::cases();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function efforts(): array
    {
        return Effort::cases();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function defaultEffort(): DriverEffort
    {
        return Effort::Medium;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cheapestModel(): DriverModel
    {
        return Model::Haiku;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function strongModel(): DriverModel
    {
        return Model::Opus;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function everydayModel(): DriverModel
    {
        return Model::Sonnet;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lowestEffort(): DriverEffort
    {
        return Effort::Low;
    }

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
    public function opensSignInPage(): bool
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
    public function takesLoginCode(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function skipPermissionsFlag(): Option
    {
        return Some::create('--dangerously-skip-permissions');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function needsCompactWindow(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function compactWindows(DriverModel $model): array
    {
        return self::COMPACT_WINDOWS;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withoutWebFlag(): string
    {
        return ClaudeArgumentBuilder::WITHOUT_WEB;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginChallengeIn(string $output): Option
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
    public function skillFolders(): array
    {
        return ['.claude/skills'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function instructionFiles(): InstructionFileFormat
    {
        return new InstructionFileFormat(
            files: ['CLAUDE.md', '.claude/CLAUDE.md'],
            readsEveryFile: true,
            importPrefix: Option::fromValue('@'),
            importDepth: 4,
            maxBytes: new None(),
            privateFiles: ['CLAUDE.local.md'],
        );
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
    public function sessionsPathInContainer(): string
    {
        return '/home/agent/.claude/projects';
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
