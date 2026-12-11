<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Enums;

use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whose login an account holds: the provider's program name, its login file and where its program reads it.
 */
#[TypeScript]
enum AccountProvider: string
{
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
    public function loginTextOf(string $secret): string
    {
        $login = match ($this) {
            self::Claude => ['claudeAiOauth' => ['accessToken' => $secret, 'refreshToken' => null, 'scopes' => ['user:inference']]],
            self::Codex => ['OPENAI_API_KEY' => $secret],
        };

        return json_encode($login, JSON_THROW_ON_ERROR);
    }

    /**
     * Where the provider's program keeps its sessions' transcripts, which a later run resumes from.
     */
    public function sessionsPlace(): string
    {
        return match ($this) {
            self::Claude => '/home/agent/.claude/projects',
            self::Codex => '/home/agent/.codex/sessions',
        };
    }

    /**
     * Where the program reads its login inside its container.
     */
    public function loginPlace(): string
    {
        return match ($this) {
            self::Claude => '/home/agent/.claude/.credentials.json',
            self::Codex => '/home/agent/.codex/auth.json',
        };
    }
}
