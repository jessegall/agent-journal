<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Updates\NetworkAddress;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * Says from the address of the request whether the user has the journal open over the home network. Only its pages are
 * open there: what a program in a terminal asks is refused.
 */
final readonly class NetworkVisit
{
    public function __construct(private UrlGenerator $urls, private NetworkAddress $network) {}

    /**
     * Whether the page is open at the address on the home network.
     */
    public function isFromNetwork(): bool
    {
        $host = parse_url($this->urls->to('/'), PHP_URL_HOST);

        return $this->network->opened()
            ->filter(static fn (string $address): bool => parse_url($address, PHP_URL_HOST) === $host)
            ->isDefined();
    }
}
