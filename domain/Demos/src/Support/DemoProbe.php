<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Throwable;

/**
 * Waits until the app answers HTTP over the run's socket.
 */
final readonly class DemoProbe
{
    private const int TRIES = 120;

    /**
     * The seconds after which no further try starts.
     */
    private const int WAIT_SECONDS = 55;

    private const int PAUSE_MILLISECONDS = 500;

    public function __construct(private Factory $http) {}

    /**
     * Whether it answered anything.
     */
    public function answers(string $socketPath): bool
    {
        $until = CarbonImmutable::now()->addSeconds(self::WAIT_SECONDS);

        try {
            $this->http->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $socketPath]])
                ->withoutRedirecting()
                ->timeout(2)
                ->retry(
                    self::TRIES,
                    self::PAUSE_MILLISECONDS,
                    static fn (Throwable $failure): bool => $failure instanceof ConnectionException
                        && CarbonImmutable::now()->lt($until),
                    throw: false,
                )
                ->head('http://demo/');

            return true;
        } catch (ConnectionException $failure) {
            report($failure);

            return false;
        }
    }
}
