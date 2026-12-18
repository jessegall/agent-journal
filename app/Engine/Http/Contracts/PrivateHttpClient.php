<?php

declare(strict_types=1);

namespace App\Engine\Http\Contracts;

use App\Engine\Http\PublicLink;
use Illuminate\Http\Client\PendingRequest;

/**
 * Requests that carry a credential, sent only to the address they were meant for.
 */
interface PrivateHttpClient
{
    /**
     * A new request that follows no redirect.
     */
    public function request(): PendingRequest;

    /**
     * A new request from the link's address, tied to the public address it was checked at, with no proxy and a connection
     * of its own.
     */
    public function toPublicLink(PublicLink $link): PendingRequest;
}
