<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Drivers\Accounts\Data\AccountSignInData;
use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverMarkData;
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

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Codex';
    }

    public function mark(): DriverMarkData
    {
        return DriverMarkData::inTextColour($this->label(), '/images/drivers/codex.svg');
    }

    public function agentDriver(): string
    {
        return ExecDriver::class;
    }

    public function terminalDriver(): string
    {
        return TerminalDriver::class;
    }

    public function models(): array
    {
        return [
            'gpt-6.2-sol',
            'gpt-6-luna',
            'gpt-6.1-terra',
            'gpt-6.2-astra',
        ];
    }

    public function efforts(): array
    {
        return [
            'medium',
            'low',
            'high',
        ];
    }

    public function signIns(): array
    {
        return [
            AccountSignInData::byLogin('Sign in with OpenAI', "Enter a short code on OpenAI's site. The rest happens by itself."),
            AccountSignInData::bySecret('API key', 'Paste an OpenAI API key; the agent bills it per token.', 'API', 'API key'),
        ];
    }

    /**
     * Codex's device login needs no input.
     */
    public function loginCommand(): array
    {
        return [
            'codex',
            'login',
            '--device-auth',
        ];
    }

    public function takesLoginCode(): bool
    {
        return false;
    }

    public function loginChallengeIn(string $output): Option
    {
        $plain = (string) preg_replace('/\x1b\[[0-9;?]*[A-Za-z]/', '', $output);
        $hasAddress = preg_match('~https://auth\.openai\.com/codex/device\S*~', $plain, $address) === 1;
        $hasCode = preg_match('/\b[A-Z0-9]{4}-[A-Z0-9]{4,5}\b/', $plain, $code) === 1;
        $isFound = $hasAddress && $hasCode;

        if (! $isFound) {
            return None::create();
        }

        return new Some(new LoginChallengeData($address[0], new Some($code[0])));
    }

    public function loginFile(): string
    {
        return 'auth.json';
    }

    public function loginFileContentsFor(string $secret): string
    {
        return json_encode(['OPENAI_API_KEY' => $secret], JSON_THROW_ON_ERROR);
    }

    public function sessionsPathInContainer(): string
    {
        return '/home/agent/.codex/sessions';
    }

    public function loginFilePathInContainer(): string
    {
        return '/home/agent/.codex/auth.json';
    }
}
