<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

/**
 * What one read found: the work to signal, the offers nobody took in time, and the engine's round.
 */
final readonly class DispatchPage
{
    /**
     * The most rows one read gives.
     */
    public const int LIMIT = 32;

    /**
     * @param  int  $round  the number of the engine's last publication
     * @param  list<WaitingWork>  $ready
     * @param  list<WaitingWork>  $expired
     */
    public function __construct(
        public int $round,
        public array $ready,
        public array $expired,
    ) {}

    public function isFull(): bool
    {
        return count($this->ready) + count($this->expired) >= self::LIMIT;
    }
}
