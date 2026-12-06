<?php

declare(strict_types=1);

namespace App\Http\Requests\Log\Dtos;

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
