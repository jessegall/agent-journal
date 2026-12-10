<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

use App\Deprecated\Sharing\Enums\GatewayAddressObservation;
use App\Deprecated\Sharing\Exceptions\GatewayOpenFailed;
use Closure;
use Illuminate\Contracts\Process\InvokedProcess;
use App\Deprecated\Sharing\Support\Gateways\GatewayChildren;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewayEndpoint;

/**
 * Opens a gateway endpoint from the program a gateway started: it looks for the program's address until the gateway
 * confirms it, the program exits or a minute passes, then keeps the program and answers the endpoint, or stops it and
 * refuses.
 *
 * @deprecated
 */
final readonly class GatewayStarter
{
    private const int CONNECT_SECONDS = 60;

    private const int LOOK_MICROSECONDS = 200_000;

    public function __construct(private GatewayChildren $children) {}

    /**
     * @param  Closure(InvokedProcess): GatewayAddressObservation  $pollAddress
     *
     * @throws GatewayOpenFailed
     */
    public function open(
        string $gatewayKey,
        GatewayOperation $operation,
        InvokedProcess $child,
        Closure $pollAddress,
    ): GatewayEndpoint {
        $seen = $this->awaitAddress($child, $pollAddress);

        if ($seen !== GatewayAddressObservation::Confirmed) {
            $this->children->end($child);

            throw $this->openFailure($seen, $gatewayKey);
        }

        $endpoint = GatewayEndpoint::forOperation($operation);
        $this->children->keep($endpoint->processReference, $child);

        return $endpoint;
    }

    private function openFailure(GatewayAddressObservation $seen, string $gatewayKey): GatewayOpenFailed
    {
        if ($seen === GatewayAddressObservation::Unexpected) {
            return GatewayOpenFailed::unexpectedAddress($gatewayKey);
        }

        return GatewayOpenFailed::noAddressInTime(
            $gatewayKey,
            self::CONNECT_SECONDS,
        );
    }

    /**
     * @param  Closure(InvokedProcess): GatewayAddressObservation  $pollAddress
     */
    private function awaitAddress(InvokedProcess $child, Closure $pollAddress): GatewayAddressObservation
    {
        $deadline = time() + self::CONNECT_SECONDS;
        $seen = $pollAddress($child);

        while ($seen === GatewayAddressObservation::Waiting && $child->running() && time() < $deadline) {
            usleep(self::LOOK_MICROSECONDS);
            $seen = $pollAddress($child);
        }

        if ($seen === GatewayAddressObservation::Waiting) {
            $seen = $pollAddress($child);
        }

        return $seen;
    }
}
