<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Domains\Contracts\ResourceStore;
use App\Engine\Options\Option;
use Illuminate\Contracts\Cache\Repository;

/**
 * Keeps how many tokens the context of a driver's model holds, for a driver that reports it only when a turn ends: the
 * next turn on that model knows it from its start.
 */
final readonly class ContextWindowStore implements ResourceStore
{
    public function __construct(private Repository $cache) {}

    /**
     * The tokens the context of the model holds; none before a turn on it reported them. Redis gives a number back as
     * text.
     *
     * @param  SessionSettings  $settings
     * @return Option<int>
     */
    public function windowFor(SessionSettings $settings): Option
    {
        return Option::fromValue($this->cache->get(self::keyOf($settings)))->map(intval(...));
    }

    /**
     * Keeps what a turn on the model reported.
     */
    public function keep(SessionSettings $settings, int $window): void
    {
        $this->cache->forever(self::keyOf($settings), $window);
    }

    /**
     * The cache key of the model of the driver.
     */
    private static function keyOf(SessionSettings $settings): string
    {
        return "context-window:{$settings->driver}:{$settings->model->value}";
    }
}
