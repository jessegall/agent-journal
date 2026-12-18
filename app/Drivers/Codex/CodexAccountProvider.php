<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Codex\Dto\CodexIdentity;
use App\Drivers\Codex\Dto\CodexLogin;
use App\Drivers\EscapeRemover;
use App\Engine\Drivers\Accounts\Data\AccountSignInData;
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
            'collaborationspawn_agent' => __('core.drivers.codex.account.tool_labels.spawn_agent'),
        ];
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
        return resource_path('terminal-programs/codex');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function sharedTerminalFiles(): array
    {
        return [
            'codex-context-usage.jq' => 'context-usage.jq',
            'codex-hooks.json' => 'hooks.json',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentDriver(): string
    {
        return ExecDriver::class;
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
    public function signIns(): array
    {
        return [
            AccountSignInData::byLogin(
                __('core.drivers.codex.account.sign_ins.title.sign_in_with'),
                __('core.drivers.codex.account.sign_ins.line.enter_a_short'),
            ),
        ];
    }

    /**
     * The email in the identity token of Codex's login file.
     */
    #[Override]
    public function accountNameIn(string $login): Option
    {
        $file = CodexLogin::from(json_decode($login, true));

        return $file->identityToken()->flatMap(self::emailOf(...));
    }

    /**
     * The email an identity token names; none for a token that names none.
     *
     * @param  string  $token
     * @return Option<string>
     */
    private static function emailOf(string $token): Option
    {
        $identity = CodexIdentity::from(json_decode(self::payloadOf($token), true));

        return Option::fromValue($identity->email);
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
        return [
            'codex',
            'login',
            '--device-auth',
        ];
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
    public function loginChallengeIn(string $output): Option
    {
        $plain = EscapeRemover::plainTextOf($output);
        $hasAddress = preg_match('~https://auth\.openai\.com/codex/device\S*~', $plain, $address) === 1;
        $hasCode = preg_match('/\b[A-Z0-9]{4}-[A-Z0-9]{4,5}\b/', $plain, $code) === 1;
        $isFound = $hasAddress && $hasCode;

        if (! $isFound) {
            return None::create();
        }

        return new Some(new LoginChallengeData($address[0], new Some($code[0])));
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
        return [
            '.agents/skills',
        ];
    }

    /**
     * AGENTS.override.md wins over AGENTS.md, nothing is imported, and 32 KiB is read at most
     * (https://developers.openai.com/codex/guides/agents-md/).
     */
    #[Override]
    public function instructionFiles(): InstructionFileFormat
    {
        return InstructionFileFormat::from([
            'files' => [
                'AGENTS.override.md',
                'AGENTS.md',
            ],
            'readsEveryFile' => false,
            'importPrefix' => null,
            'importDepth' => 0,
            'maxBytes' => 32768,
            'privateFiles' => [],
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function loginFileContentsFor(string $secret): string
    {
        return json_encode(['OPENAI_API_KEY' => $secret], JSON_THROW_ON_ERROR);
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
}
