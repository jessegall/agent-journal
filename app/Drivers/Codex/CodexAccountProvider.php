<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Codex\Dto\CodexIdentity;
use App\Drivers\Codex\Dto\CodexLogin;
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
use Illuminate\Container\Container;
use Override;

/**
 * Codex's logins: a pasted API key, or its device login, which shows an address and a code to enter there.
 */
final readonly class CodexAccountProvider extends AccountProvider
{
    /**
     * The value Codex accounts are stored under.
     */
    public const string KEY = 'codex';

    /**
     * Prints the names of the models Codex offers, without those of a trial, each with the size of its context after it.
     */
    private const string LIST_MODELS = 'codex debug models | jq -r \'.models[] | select(.visibility == "list")'
        .' | "\(.slug):\(.context_window // "")"\'';

    /**
     * The most of a model's context, in percent, after which Codex compacts it; it leaves a larger size out without a word.
     */
    private const int COMPACTION_PERCENT_LIMIT = 90;

    /**
     * The step between two sizes to choose from, in tokens.
     */
    private const int COMPACT_WINDOW_STEP = 100_000;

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
        return __('core.drivers.codex.account.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(): DriverMarkData
    {
        return DriverMarkData::inTextColour($this->label(), '/images/drivers/codex.svg');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function drivers(): array
    {
        return [
            AppServerDriver::class,
            ExecDriver::class,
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
            'Bash' => __('core.drivers.codex.account.tool_labels.bash'),
            'shell' => __('core.drivers.codex.account.tool_labels.shell'),
            'exec_command' => __('core.drivers.codex.account.tool_labels.exec_command'),
            'apply_patch' => __('core.drivers.codex.account.tool_labels.apply_patch'),
            'spawn_agent' => __('core.drivers.codex.account.tool_labels.spawn_agent'),
            'web_search' => __('core.drivers.codex.account.tool_labels.web_search'),
            'webrun' => __('core.drivers.codex.account.tool_labels.web_search'),
            'collaborationsend_message' => __('core.drivers.codex.account.tool_labels.send_message'),
            'collaborationfollowup_task' => __('core.drivers.codex.account.tool_labels.send_message'),
            'collaborationspawn_agent' => __('core.drivers.codex.account.tool_labels.spawn_agent'),
            'collaborationwait_agent' => __('core.drivers.codex.account.tool_labels.wait_agent'),
            'collaborationinterrupt_agent' => __('core.drivers.codex.account.tool_labels.interrupt_agent'),
            'collaborationlist_agents' => __('core.drivers.codex.account.tool_labels.list_agents'),
            'clocksleep' => __('core.drivers.codex.account.tool_labels.sleep'),
            'clockcurr_time' => __('core.drivers.codex.account.tool_labels.current_time'),
            'view_image' => __('core.drivers.codex.account.tool_labels.view_image'),
            'request_user_input_async' => __('core.drivers.codex.account.tool_labels.ask_user'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolsWithPublicDetail(): array
    {
        return ['web_search', 'webrun', 'collaborationsend_message', 'collaborationfollowup_task'];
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
        return resource_path('terminal-drivers/codex');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function homeCacheFolders(): array
    {
        return ['.codex'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openRunFolders(): array
    {
        return ['sessions', 'skills'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedTerminalFiles(): array
    {
        $folder = $this->resourceFolder();

        return [
            'codex-context-usage.jq' => "{$folder}/context-usage.jq",
            'codex-hooks.json' => "{$folder}/hooks.json",
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentDriver(): string
    {
        return AppServerDriver::class;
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
     */
    #[Override]
    public function models(): array
    {
        return self::modelReader()->models();
    }

    /**
     * The model of the name, or the newest of its family for a name an earlier Codex had, such as one kept with an
     * agent.
     *
     * @param  string  $name
     * @return Option<DriverModel>
     */
    #[Override]
    public function findModel(string $name): Option
    {
        return self::modelReader()->find($name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function modelListCommand(): array
    {
        return ['sh', '-c', self::LIST_MODELS];
    }

    /**
     * The models of the Codex agents run on now.
     */
    private static function modelReader(): ModelReader
    {
        return Container::getInstance()->make(ModelReader::class);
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
        return Model::Luna;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function strongModel(): DriverModel
    {
        return Model::Astra;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function everydayModel(): DriverModel
    {
        return Model::Sol;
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
        return __('core.drivers.codex.account.company');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function opensSignInPage(): bool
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
    public function takesLoginCode(): bool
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
    public function skipPermissionsFlag(): Option
    {
        return Some::create('--dangerously-bypass-approvals-and-sandbox');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function needsCompactWindow(): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function compactWindows(DriverModel $model): array
    {
        $most = self::modelReader()->contextWindowOf($model->key())
            ->map(static fn (int $window): int => intdiv($window * self::COMPACTION_PERCENT_LIMIT, 100))
            ->getOrElse(0);

        if ($most < self::COMPACT_WINDOW_STEP) {
            return [];
        }

        return range(self::COMPACT_WINDOW_STEP, $most, self::COMPACT_WINDOW_STEP);
    }

    /**
     * {@inheritDoc}
     *
     * The terminal writes it in the settings of the chat; only the command of an older journal still hands it to Codex.
     */
    #[Override]
    public function withoutWebFlag(): string
    {
        return '--config=web_search="disabled"';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginChallengeIn(string $output): Option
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
    public function skillFolders(): array
    {
        return ['.agents/skills'];
    }

    /**
     * AGENTS.override.md wins over AGENTS.md, nothing is imported, and it reads as many bytes as project_doc_max_bytes
     * says in the settings the journal gives it (https://developers.openai.com/codex/guides/agents-md/).
     */
    #[Override]
    public function instructionFiles(): InstructionFileFormat
    {
        return new InstructionFileFormat(
            files: ['AGENTS.override.md', 'AGENTS.md'],
            readsEveryFile: false,
            importPrefix: new None(),
            importDepth: 0,
            maxBytes: Option::fromValue(131072),
            privateFiles: [],
        );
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
    public function sessionsPathInContainer(): string
    {
        return '/home/agent/.codex/sessions';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginFilePathInContainer(): string
    {
        return '/home/agent/.codex/auth.json';
    }

    /**
     * {@inheritDoc}
     *
     * The model writes a script around each tool, whose output Codex cuts in the middle unless the script requests
     * more.
     */
    #[Override]
    public function longOutputWords(): Option
    {
        return new Some(__('core.drivers.codex.account.long_output'));
    }
}
