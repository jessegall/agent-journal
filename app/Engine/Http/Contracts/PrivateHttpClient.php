<?php

declare(strict_types=1);

namespace App\Engine\Http\Contracts;

use App\Engine\Http;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\ResponseSizeLimit;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Client\PendingRequest;

/**
 * Requests that carry a credential, sent only to the address they were meant for.
 */
#[Scoped]
#[Bind(Http\PrivateHttpClient::class)]
interface PrivateHttpClient
{
    /**
     * A new request that follows no redirect.
     */
    public function request(): PendingRequest;

    /**
     * A new request to an https address on the public internet, tied to the one address it was checked at, with no proxy
     * and a connection of its own. Looking the address up counts in the seconds.
     *
     * @param  string  $url
     * @param  ResponseSizeLimit  $limit  the most bytes the answer may have
     * @param  int  $seconds
     * @return PendingRequest
     *
     * @throws PublicAddressRefused
     */
    public function toPublicUrl(string $url, ResponseSizeLimit $limit, int $seconds): PendingRequest;

    /**
     * The same request to a server that may have a port of its own, such as the one with the Git repositories of a
     * user.
     *
     * @param  string  $url
     * @param  ResponseSizeLimit  $limit  the most bytes the answer may have
     * @param  int  $seconds
     * @return PendingRequest
     *
     * @throws PublicAddressRefused
     */
    public function toPublicServer(string $url, ResponseSizeLimit $limit, int $seconds): PendingRequest;
}
