<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Enums;

use App\Engine\Drivers\Accounts\Data\LoginChallengeData;
use App\Engine\Drivers\Data\DriverMarkData;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whose login an account holds: the provider's program name, its login file and where its program reads it.
 */
#[TypeScript]
enum AccountProvider: string
{
    /**
     * The file a login's container finds the code the user pastes back in.
     */
    public const string LOGIN_CODE_FILE = '/journal-sign-in/code';

    case Claude = 'claude';
    case Codex = 'codex';

    /**
     * The provider's name as the journal shows it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Claude => 'Claude',
            self::Codex => 'Codex',
        };
    }

    /**
     * How the provider's programs are shown: its name and its product mark.
     */
    public function mark(): DriverMarkData
    {
        $label = $this->label();

        return match ($this) {
            self::Claude => DriverMarkData::inOwnColours($label, '/images/drivers/claude-code.svg'),
            self::Codex => DriverMarkData::inTextColour($label, '/images/drivers/codex.svg'),
        };
    }

    /**
     * The driver an agent on the provider runs on.
     */
    public function agentDriver(): string
    {
        return match ($this) {
            self::Claude => 'claude.stream-json',
            self::Codex => 'codex.exec',
        };
    }

    /**
     * The provider whose agents run on the driver; none for a driver no provider's agents use.
     *
     * @return Option<self>
     */
    public static function ofAgentDriver(string $driver): Option
    {
        foreach (self::cases() as $provider) {
            $isProvidersDriver = $provider->agentDriver() === $driver;

            if ($isProvidersDriver) {
                return new Some($provider);
            }
        }

        return None::create();
    }

    /**
     * The models an agent on the provider may run, the default first.
     *
     * @return list<string>
     */
    public function models(): array
    {
        return match ($this) {
            self::Claude => [
                'sonnet',
                'haiku',
                'opus',
                'fable',
            ],
            self::Codex => [
                'gpt-6.2-sol',
                'gpt-6-luna',
                'gpt-6.1-terra',
                'gpt-6.2-astra',
            ],
        };
    }

    /**
     * How hard an agent on the provider may think, the default first.
     *
     * @return list<string>
     */
    public function efforts(): array
    {
        return [
            'medium',
            'low',
            'high',
        ];
    }

    /**
     * The command that runs the provider's own login in its image. Claude's login reads the pasted code from its
     * terminal, so the code, then Enter, is fed to it once the reply file holds it; Codex's device login needs nothing.
     *
     * @return list<string>
     */
    public function loginCommand(): array
    {
        $reply = self::LOGIN_CODE_FILE;
        $input = '/tmp/journal-sign-in-input';
        $feed = "until [ -s {$reply} ]; do sleep 1; done; cat {$reply}; printf '\\r'; sleep 60";

        return match ($this) {
            self::Claude => [
                'sh',
                '-c',
                "mkfifo {$input}; { {$feed}; } > {$input} & exec script -qfec 'claude auth login --claudeai' /dev/null < {$input}",
            ],
            self::Codex => [
                'codex',
                'login',
                '--device-auth',
            ],
        };
    }

    /**
     * The folder the provider's login writes its login file to, inside its image.
     */
    public function loginFolder(): string
    {
        return dirname($this->loginFilePathInContainer());
    }

    /**
     * Whether the user pastes a code back into the login.
     */
    public function takesLoginCode(): bool
    {
        return $this === self::Claude;
    }

    /**
     * What the login asks the user to do, read from what it printed; none until it printed it.
     *
     * @return Option<LoginChallengeData>
     */
    public function loginChallengeIn(string $output): Option
    {
        $plain = (string) preg_replace('/\x1b\[[0-9;?]*[A-Za-z]/', '', $output);

        return match ($this) {
            self::Claude => self::claudeChallengeIn($plain),
            self::Codex => self::codexChallengeIn($plain),
        };
    }

    /**
     * The name of the provider's login file in an account's folder.
     */
    public function loginFile(): string
    {
        return match ($this) {
            self::Claude => '.credentials.json',
            self::Codex => 'auth.json',
        };
    }

    /**
     * The text of the provider's login file for a pasted secret: a Claude setup token or a Codex API key.
     */
    public function loginFileContentsFor(string $secret): string
    {
        $login = match ($this) {
            self::Claude => ['claudeAiOauth' => [
                'accessToken' => $secret,
                'refreshToken' => null,
                'scopes' => ['user:inference'],
            ]],
            self::Codex => ['OPENAI_API_KEY' => $secret],
        };

        return json_encode($login, JSON_THROW_ON_ERROR);
    }

    /**
     * Where the provider's program keeps its sessions' transcripts, which a later run resumes from.
     */
    public function sessionsPathInContainer(): string
    {
        return match ($this) {
            self::Claude => '/home/agent/.claude/projects',
            self::Codex => '/home/agent/.codex/sessions',
        };
    }

    /**
     * Where the program reads its login inside its container.
     */
    public function loginFilePathInContainer(): string
    {
        return match ($this) {
            self::Claude => '/home/agent/.claude/.credentials.json',
            self::Codex => '/home/agent/.codex/auth.json',
        };
    }

    /**
     * Claude's authorize address, which gives a code to paste back.
     *
     * @return Option<LoginChallengeData>
     */
    private static function claudeChallengeIn(string $output): Option
    {
        $isFound = preg_match('~https://claude\.ai/oauth/authorize\?[^\s\x07]+~', $output, $match) === 1;

        if (! $isFound) {
            return None::create();
        }

        return new Some(new LoginChallengeData($match[0], None::create()));
    }

    /**
     * Codex's device address and the code to enter there.
     *
     * @return Option<LoginChallengeData>
     */
    private static function codexChallengeIn(string $output): Option
    {
        $hasAddress = preg_match('~https://auth\.openai\.com/codex/device\S*~', $output, $address) === 1;
        $hasCode = preg_match('/\b[A-Z0-9]{4}-[A-Z0-9]{4,5}\b/', $output, $code) === 1;
        $isFound = $hasAddress && $hasCode;

        if (! $isFound) {
            return None::create();
        }

        return new Some(new LoginChallengeData($address[0], new Some($code[0])));
    }
}
