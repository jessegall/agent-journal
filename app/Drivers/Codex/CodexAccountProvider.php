<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\Codex\Dtos\CodexIdentity;
use App\Drivers\Codex\Dtos\CodexLogin;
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
 * Codex's logins: a pasted API key, or its device login, which shows an address and a code to enter there.
 */
final readonly class CodexAccountProvider extends AccountProvider
{
    /**
     * The value Codex accounts are stored under.
     */
    public const string KEY = 'codex';

    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    #[Override]
    public function label(): string
    {
        return 'Codex';
    }

    #[Override]
    public function mark(): DriverMarkData
    {
        return DriverMarkData::inTextColour($this->label(), '/images/drivers/codex.svg');
    }

    #[Override]
    public function drivers(): array
    {
        return [
            AppServerDriver::class,
            ExecDriver::class,
            TerminalDriver::class,
        ];
    }

    #[Override]
    public function toolLabels(): array
    {
        return [
            'Bash' => 'Ran a command',
            'shell' => 'Ran a command',
            'exec_command' => 'Ran a command',
            'apply_patch' => 'Changed a file',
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
        return resource_path('terminal-programs/codex');
    }

    #[Override]
    public function sharedTerminalFiles(): array
    {
        return [
            'codex-context-usage.jq' => 'context-usage.jq',
            'codex-hooks.json' => 'hooks.json',
        ];
    }

    #[Override]
    public function agentDriver(): string
    {
        return ExecDriver::class;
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
        return Model::Luna;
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
            AccountSignInData::byLogin('Sign in with OpenAI', "Enter a short code on OpenAI's site. The rest happens by itself."),
            AccountSignInData::bySecret('API key', 'Paste an OpenAI API key; the agent bills it per token.', 'API', 'API key'),
        ];
    }

    /**
     * The email in the identity token of Codex's login file.
     */
    #[Override]
    public function accountNameIn(string $login): Option
    {
        $file = CodexLogin::from(json_decode($login, true));
        $identity = CodexIdentity::from(json_decode(self::payloadOf($file->identityToken()), true));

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

    #[Override]
    public function takesLoginCode(): bool
    {
        return false;
    }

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

    #[Override]
    public function loginFile(): string
    {
        return 'auth.json';
    }

    #[Override]
    public function loginFileContentsFor(string $secret): string
    {
        return json_encode(['OPENAI_API_KEY' => $secret], JSON_THROW_ON_ERROR);
    }

    #[Override]
    public function sessionsPathInContainer(): string
    {
        return '/home/agent/.codex/sessions';
    }

    #[Override]
    public function loginFilePathInContainer(): string
    {
        return '/home/agent/.codex/auth.json';
    }
}
