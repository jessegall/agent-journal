<?php

declare(strict_types=1);

namespace App\Requests\Values;

use App\Requests\Data\RequestLogPageInput;

/**
 * What a read of the request log keeps: a status class (2 for 2xx and so on), a method, a text in the path or route
 * name, an actor type, and only the requests slower than the slow mark; each left out keeps every request.
 */
final readonly class RequestLogFilter
{
    /**
     * A request slower than this many milliseconds is slow.
     */
    public const int SLOW_MS = 1000;

    public function __construct(
        public int|null $statusClass,
        public string|null $method,
        public string|null $search,
        public string|null $actorType,
        public bool $isSlowOnly,
    ) {}

    public static function of(RequestLogPageInput $input): self
    {
        return new self(
            $input->statusClass,
            $input->method === null ? null : strtoupper($input->method),
            $input->search === null || trim($input->search) === '' ? null : trim($input->search),
            $input->actorType,
            $input->isSlowOnly,
        );
    }
}
