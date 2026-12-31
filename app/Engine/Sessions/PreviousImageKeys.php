<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps which drivers start on the image of the version before, as making their new one failed.
 */
#[Scoped]
final readonly class PreviousImageKeys
{
    public function __construct(private Repository $cache) {}

    /**
     * Has the driver start on the image of the previous key for as long as its image would be of the wanted key.
     */
    public function keep(string $providerKey, string $wantedKey, string $previousKey): void
    {
        $this->cache->forever(self::wantedEntry($providerKey), $wantedKey);
        $this->cache->forever(self::previousEntry($providerKey, $wantedKey), $previousKey);
    }

    /**
     * The key of the image the driver starts on in place of the wanted one; none when it starts on its own.
     *
     * @param  string  $providerKey
     * @param  string  $wantedKey
     * @return Option<string>
     */
    public function of(string $providerKey, string $wantedKey): Option
    {
        return Option::fromValue($this->cache->get(self::previousEntry($providerKey, $wantedKey)));
    }

    /**
     * Whether the driver starts on an earlier image.
     */
    public function has(string $providerKey): bool
    {
        return $this->cache->has(self::wantedEntry($providerKey));
    }

    /**
     * Has the driver start on its own image again.
     */
    public function forget(string $providerKey): void
    {
        foreach (Option::fromValue($this->cache->get(self::wantedEntry($providerKey))) as $wantedKey) {
            $this->cache->forget(self::previousEntry($providerKey, $wantedKey));
            $this->cache->forget(self::wantedEntry($providerKey));
        }
    }

    /**
     * Where the wanted key of the driver is kept.
     */
    private static function wantedEntry(string $providerKey): string
    {
        return "agent-images.wanted.{$providerKey}";
    }

    /**
     * Where the key the driver starts on in place of the wanted one is kept.
     */
    private static function previousEntry(string $providerKey, string $wantedKey): string
    {
        return "agent-images.previous.{$providerKey}.{$wantedKey}";
    }
}
