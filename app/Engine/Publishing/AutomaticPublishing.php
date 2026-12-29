<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Settings\Contracts\Settings;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether changes of the agents' files publish by themselves, and whether somebody still writes in one of the texts.
 */
#[Scoped]
final readonly class AutomaticPublishing
{
    /**
     * The setting for whether changes publish by themselves.
     */
    public const string SETTING = 'publishing.automatic';

    /**
     * How long after the last words a text counts as finished, in seconds.
     */
    public const int WRITING_SECONDS = 300;

    /**
     * The cache key that is there while somebody writes.
     */
    private const string WRITING_KEY = 'publishing:text-being-written';

    public function __construct(private Settings $settings, private Repository $cache) {}

    /**
     * Whether changes publish by themselves.
     */
    public function isOn(): bool
    {
        return $this->settings->isOn(self::SETTING);
    }

    /**
     * Records that somebody wrote in a text now.
     */
    public function recordWriting(): void
    {
        $this->cache->put(self::WRITING_KEY, true, self::WRITING_SECONDS);
    }

    /**
     * Whether somebody is still writing a text.
     */
    public function isWriting(): bool
    {
        return $this->cache->has(self::WRITING_KEY);
    }

    /**
     * Whether an agent that starts gets the changes: also none while somebody writes, as it would get half a sentence.
     */
    public function reachesStartingAgents(): bool
    {
        return $this->isOn() && ! $this->isWriting();
    }
}
