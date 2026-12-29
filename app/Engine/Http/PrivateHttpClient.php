<?php

declare(strict_types=1);

namespace App\Engine\Http;

use GuzzleHttp\Handler\CurlHandler;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Laravel's HTTP client with redirects turned off, so a credential never follows one to another address.
 */
#[Scoped]
final readonly class PrivateHttpClient implements Contracts\PrivateHttpClient
{
    /**
     * The most seconds it takes to reach an address.
     */
    private const int CONNECT_SECONDS_LIMIT = 5;

    public function __construct(
        private Factory $http,
        private Contracts\DnsHostResolver $hosts,
    ) {}

    #[Override]
    public function request(): PendingRequest
    {
        return $this->http->withoutRedirecting();
    }

    #[Override]
    public function toPublicUrl(string $url, ResponseSizeLimit $limit, int $seconds): PendingRequest
    {
        $startedAt = hrtime(true);

        return $this->requestTo(PublicLink::of($url, $this->hosts), $limit, $seconds, $startedAt);
    }

    #[Override]
    public function toPublicServer(string $url, ResponseSizeLimit $limit, int $seconds): PendingRequest
    {
        $startedAt = hrtime(true);

        return $this->requestTo(PublicLink::ofServer($url, $this->hosts), $limit, $seconds, $startedAt);
    }

    /**
     * A request to the link, tied to the address it was checked at.
     *
     * @param  PublicLink  $link
     * @param  ResponseSizeLimit  $limit
     * @param  int  $seconds
     * @param  int  $startedAt  when looking the address up began, in nanoseconds
     * @return PendingRequest
     */
    private function requestTo(
        PublicLink $link,
        ResponseSizeLimit $limit,
        int $seconds,
        int $startedAt,
    ): PendingRequest {
        $resolvingSeconds = (hrtime(true) - $startedAt) / 1_000_000_000;

        return $this->request()->setHandler(new CurlHandler())->baseUrl($link->url)->withOptions([
            'verify' => true,
            'proxy' => ['no' => ['*']],
            'progress' => $limit,
            'connect_timeout' => self::CONNECT_SECONDS_LIMIT,
            'timeout' => max(1, $seconds - $resolvingSeconds),
            'curl' => [
                CURLOPT_RESOLVE => [$link->pinned()],
                CURLOPT_FRESH_CONNECT => true,
                CURLOPT_FORBID_REUSE => true,
            ],
        ]);
    }
}
