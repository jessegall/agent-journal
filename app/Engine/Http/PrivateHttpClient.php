<?php

declare(strict_types=1);

namespace App\Engine\Http;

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
}
