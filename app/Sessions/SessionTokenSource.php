<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Sessions\Contracts\SessionTokenSource as SessionTokenSourceContract;
use App\Sessions\Exceptions\SessionTokenRefused;
use App\Sessions\Exceptions\StartSettingMissing;
use App\Sessions\Support\StartProfileKey;
use App\Sessions\Support\StartProfilePin;
use Illuminate\Container\Attributes\Config;

/**
 * The start token read from JOURNAL_URL and JOURNAL_START_TOKEN in the driver's environment, refused when a
 * value is missing or a placeholder, or when the address leaves this machine and the installation's private network
 * without HTTPS.
 */
final readonly class SessionTokenSource implements SessionTokenSourceContract
{
    private const array LOOPBACK_HOSTS = [
        'localhost',
        '127.0.0.1',
        '::1',
        '[::1]',
    ];

    public function __construct(
        private StartEnvironment $start,
        #[Config('journal.agents.private_journal_url')]
        private string $privateJournalUrl,
    ) {}

    /**
     * @throws StartSettingMissing
     * @throws SessionTokenRefused
     */
    public function forCurrentStart(): AgentClientConfiguration
    {
        $journalUrl = rtrim($this->usable(AgentClientConfiguration::JOURNAL_URL), '/');
        $token = $this->usable(AgentClientConfiguration::START_TOKEN);

        $isPrivate = in_array(parse_url($journalUrl, PHP_URL_HOST), self::LOOPBACK_HOSTS, true)
            || $journalUrl === rtrim($this->privateJournalUrl, '/');

        if ($this->hasInsecureJournalUrl($journalUrl, $isPrivate)) {
            throw SessionTokenRefused::insecureUrl($journalUrl);
        }

        return new AgentClientConfiguration($journalUrl, $token, $this->profile());
    }

    /**
     * The profile the start was pinned to; a missing or malformed pin is refused like any other credential.
     *
     * @throws StartSettingMissing
     * @throws SessionTokenRefused
     */
    private function profile(): StartProfilePin
    {
        $key = $this->usable(AgentClientConfiguration::PROFILE);
        $revision = $this->usable(AgentClientConfiguration::PROFILE_REVISION);

        if ($this->hasValidRevision($revision)) {
            throw SessionTokenRefused::placeholder(AgentClientConfiguration::PROFILE_REVISION);
        }

        return new StartProfilePin(StartProfileKey::fromString($key), (int) $revision);
    }

    private function usable(string $name): string
    {
        $credential = $this->start->value($name);

        if ($this->hasInvalidCredential($credential)) {
            throw SessionTokenRefused::placeholder($name);
        }

        return $credential;
    }

    private function hasValidRevision(string $revision): bool
    {
        return preg_match('/^[1-9][0-9]{0,8}$/', $revision) !== 1;
    }

    private function hasInsecureJournalUrl(string $journalUrl, bool $isPrivate): bool
    {
        return parse_url($journalUrl, PHP_URL_SCHEME) !== 'https' && ! $isPrivate;
    }

    private function hasInvalidCredential(string $credential): bool
    {
        return trim($credential) === '' || str_contains($credential, '${') || str_contains($credential, '<');
    }
}
