<?php

declare(strict_types=1);

namespace App\Sharing\Support\Gateways;

use App\Sharing\Enums\GatewayAddressCheck;
use App\Sharing\Exceptions\GatewayOpenFailed;
use Closure;
use Illuminate\Contracts\Process\InvokedProcess;

/**
 * Opens a gateway endpoint from the program a gateway started: it looks for the program's address until the gateway
 * confirms it, the program exits or a minute passes, then keeps the program and answers the endpoint, or stops it and
 * refuses.
 */
final readonly class GatewayStarter
{
    private const int CONNECT_SECONDS = 60;

    private const int LOOK_MICROSECONDS = 200_000;

    public function __construct(private GatewayChildren $children) {}

    /**
     * @param  Closure(InvokedProcess): GatewayAddressCheck  $checkAddress
     *
     * @throws GatewayOpenFailed
     */
    public function open(
        string $gatewayKey,
        GatewayOperation $operation,
        InvokedProcess $child,
        Closure $checkAddress,
    ): GatewayEndpoint {
        $seen = $this->awaitAddress($child, $checkAddress);

        if ($seen !== GatewayAddressCheck::Confirmed) {
            $this->children->end($child);

            throw $this->openFailure($seen, $gatewayKey);
        }

        $endpoint = GatewayEndpoint::forOperation($operation);
        $this->children->keep($endpoint->processReference, $child);

        return $endpoint;
    }

    private function openFailure(GatewayAddressCheck $seen, string $gatewayKey): GatewayOpenFailed
    {
        if ($seen === GatewayAddressCheck::Unexpected) {
            return GatewayOpenFailed::unexpectedAddress($gatewayKey);
        }

        return GatewayOpenFailed::noAddressInTime(
            $gatewayKey,
            self::CONNECT_SECONDS,
        );
    }

    /** @param Closure(InvokedProcess): GatewayAddressCheck $checkAddress */
    private function awaitAddress(InvokedProcess $child, Closure $checkAddress): GatewayAddressCheck
    {
        $deadline = time() + self::CONNECT_SECONDS;
        $seen = $checkAddress($child);

        while ($seen === GatewayAddressCheck::Waiting && $child->running() && time() < $deadline) {
            usleep(self::LOOK_MICROSECONDS);
            $seen = $checkAddress($child);
        }

        if ($seen === GatewayAddressCheck::Waiting) {
            $seen = $checkAddress($child);
        }

        return $seen;
    }
}
