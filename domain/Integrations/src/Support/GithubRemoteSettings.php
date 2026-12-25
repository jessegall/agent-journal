<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Projects\Contracts\RemoteSettingsSource;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * Has the journal's own Git read GitHub through the relay, which signs in with the account the agent may use. The key it
 * gets only reads, and only for a few minutes.
 */
final readonly class GithubRemoteSettings implements RemoteSettingsSource
{
    private const string GITHUB = 'https://github.com/';

    private const string RELAY = '/git/github/';

    /**
     * The name before the key in the login of Git; the relay reads the key alone.
     */
    private const string USERNAME = 'journal';

    public function __construct(
        private FetchKeyStore $keys,
        private WorkingRunReader $runs,
        #[Config('journal.docker.journal_origin')]
        private string $journalOrigin,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingsFor(string $actorId): array
    {
        $run = $this->runs->callingRun()->orElse($this->runs->lastRunOf($actorId));
        $key = $this->keys->issueFor($actorId, $run);
        $login = base64_encode(self::USERNAME.":{$key}");

        return [
            "url.{$this->journalOrigin}".self::RELAY.'.insteadOf' => self::GITHUB,
            "http.{$this->journalOrigin}/.extraHeader" => "Authorization: Basic {$login}",
        ];
    }
}
