<?php

declare(strict_types=1);

namespace App\Agents;

use Illuminate\Contracts\Config\Repository;

/**
 * The dispatcher's numbers, read from the journal's config (journal.agents.dispatcher).
 *
 * @deprecated
 */
final readonly class TurnDispatchConfiguration
{
    private const int NANOSECONDS_PER_SECOND = 1_000_000_000;

    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    public function __construct(private Repository $config) {}

    /**
     * The most turns the dispatcher starts at once.
     */
    public function mostStarting(): int
    {
        return $this->config->integer('journal.agents.dispatcher.most_starting');
    }

    /**
     * How long one start may take before its child is killed, in nanoseconds.
     */
    public function startLimitNanoseconds(): int
    {
        return $this->config->integer('journal.agents.dispatcher.start_limit_seconds') * self::NANOSECONDS_PER_SECOND;
    }

    /**
     * How long the dispatcher rests when nothing is due, in nanoseconds.
     */
    public function restNanoseconds(): int
    {
        return $this->config->integer('journal.agents.dispatcher.rest_milliseconds') * self::NANOSECONDS_PER_MILLISECOND;
    }
}
