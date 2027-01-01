<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Contracts\Config\Repository;

/**
 * The address a screen is played at: another site than the journal's page, so the browser itself keeps them apart.
 */
final readonly class PlayDoor
{
    private const array LOOPBACKS = [
        'localhost' => '127.0.0.1',
        '127.0.0.1' => 'localhost',
    ];

    public function __construct(private Repository $config) {}

    /**
     * The origin of the door for a page at that origin; none when play is not set up for it. On one's own machine that
     * is the other name of it at the door's port, and for a served domain the second domain the owner named.
     *
     * @param  string  $journalOrigin
     * @return Option<string>
     */
    public function of(string $journalOrigin): Option
    {
        $scheme = (string) parse_url($journalOrigin, PHP_URL_SCHEME);
        $host = (string) parse_url($journalOrigin, PHP_URL_HOST);

        if (array_key_exists($host, self::LOOPBACKS)) {
            return $this->configured('artifacts.play_port')
                ->map(static fn (string $port): string => "{$scheme}://".self::LOOPBACKS[$host].":{$port}");
        }

        if (! $this->isServed($scheme, $host)) {
            return new None();
        }

        return $this->configured('artifacts.play_domain')
            ->filter(static fn (string $domain): bool => $domain !== $host)
            ->map(static fn (string $domain): string => "https://{$domain}");
    }

    /**
     * Whether the owner set Play off: its port or its second domain stands in the settings with nothing in it.
     */
    public function isOff(): bool
    {
        return $this->isSetEmpty('artifacts.play_port') || $this->isSetEmpty('artifacts.play_domain');
    }

    /**
     * Whether the setting is there with nothing in it.
     */
    private function isSetEmpty(string $key): bool
    {
        $value = $this->config->get($key);

        return is_string($value) && blank($value);
    }

    /**
     * Whether the page is that of the domain the journal is served at.
     */
    private function isServed(string $scheme, string $host): bool
    {
        return $scheme === 'https' && $this->configured('artifacts.journal_domain')
            ->filter(static fn (string $domain): bool => $domain === $host)->isDefined();
    }

    /**
     * What is set under the key; none when nothing is.
     *
     * @param  string  $key
     * @return Option<string>
     */
    private function configured(string $key): Option
    {
        return Option::fromValue($this->config->get($key))->map(strval(...))->filter(filled(...));
    }
}
