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
    public function __construct(private Factory $http) {}

    #[Override]
    public function request(): PendingRequest
    {
        return $this->http->withoutRedirecting();
    }

    #[Override]
    public function toPublicLink(PublicLink $link): PendingRequest
    {
        return $this->request()->setHandler(new CurlHandler())->baseUrl($link->url)->withOptions([
            'verify' => true,
            'proxy' => ['no' => ['*']],
            'curl' => [
                CURLOPT_RESOLVE => [$link->pinned()],
                CURLOPT_FRESH_CONNECT => true,
                CURLOPT_FORBID_REUSE => true,
            ],
        ]);
    }
}
