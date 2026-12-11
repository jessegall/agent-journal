<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Enums;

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
     * The name of the provider's login file.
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
