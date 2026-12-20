<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandBuiltRequests;

final readonly class WrittenRequest
{
    /**
     * @param  resource  $socket
     * @param  string  $path
     * @return void
     */
    public function send(mixed $socket, string $path): void
    {
        $lines = [
            'GET /version HTTP/1.1',
            "GET {$path} HTTP/1.1\r\nHost: docker\r\n\r\n",
        ];

        fwrite($socket, implode("\r\n", $lines));
    }

    public function answer(): string
    {
        return "HTTP/1.1 200 OK\r\nContent-Length: 0\r\n\r\n";
    }
}
