<?php

declare(strict_types=1);

namespace App\Engine\Http;

use GuzzleHttp\Handler\CurlHandler;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Override;

/**
 * Laravel's HTTP client with redirects turned off, so a credential never follows one to another address.
 */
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
        $link = PublicLink::of($url, $this->hosts);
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
