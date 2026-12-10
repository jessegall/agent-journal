<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Log\Dtos\Support;

/**
 * @deprecated
 */
final readonly class RequestLogLine
{
    public function __construct(
        public string $method,
        public string $path,
        public string|null $routeName,
        public int $status,
        public int $durationMs,
    ) {}
}
