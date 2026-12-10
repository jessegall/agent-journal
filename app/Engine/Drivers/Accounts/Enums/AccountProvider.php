<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Enums;

/**
 * Whose login an account holds: the provider's program name, its login file and where its program reads it.
 */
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
