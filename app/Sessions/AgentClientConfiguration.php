<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Sessions\Support\StartProfilePin;

/**
 * Where a started driver reaches the journal and the token it signs its calls with, both given to its environment
 * by the start.
 */
final readonly class AgentClientConfiguration
{
    /**
     * The variables a started process reads its credentials from, the same for both entry points: journal-hook and
     * the MCP endpoint.
     */
    public const string JOURNAL_URL = 'JOURNAL_URL';

    public const string START_TOKEN = 'JOURNAL_START_TOKEN';

    public const string PROFILE = 'JOURNAL_PROFILE';

    public const string PROFILE_REVISION = 'JOURNAL_PROFILE_REVISION';

    public function __construct(
        public string $journalUrl,
        public string $token,
        public StartProfilePin $profile,
        public int $timeoutSeconds = 10,
    ) {}

    /**
     * The credentials as the environment of a process the journal instructs the host to open, each variable as NAME=value.
     *
     * @return list<string>
     */
    public function environment(): array
    {
        $variables = $this->variables();
        $names = array_keys($variables);

        return array_map(
            fn (string $name, string $value) => "{$name}={$value}",
            $names,
            $variables,
        );
    }

    /**
     * The credentials by their variable's name, as a driver's configuration hands them to a server it starts.
     *
     * @return array<string, string>
     */
    public function variables(): array
    {
        return [
            self::JOURNAL_URL => $this->journalUrl,
            self::START_TOKEN => $this->token,
            self::PROFILE => $this->profile->key->key,
            self::PROFILE_REVISION => (string) $this->profile->revision,
        ];
    }
}
