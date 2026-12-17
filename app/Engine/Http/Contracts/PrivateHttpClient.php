<?php

declare(strict_types=1);

namespace App\Engine\Http\Contracts;

use App\Engine\Http;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Http\Client\PendingRequest;

/**
 * Requests that carry a credential, sent only to the address they were meant for.
 */
#[Bind(Http\PrivateHttpClient::class)]
interface PrivateHttpClient
{
    /**
     * A new request that follows no redirect.
     */
    public function request(): PendingRequest;
}
