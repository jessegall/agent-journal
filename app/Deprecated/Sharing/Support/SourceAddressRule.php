<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use Illuminate\Http\Request;

/**
 * How a gateway's forwarded requests name the visitor's address: by none, so forwarded headers are ignored, or by one
 * header the gateway is proven to overwrite. The loopback peer of the listener never names a visitor.
 *
 * @deprecated
 */
final readonly class SourceAddressRule
{
    private function __construct(private string|null $header = null) {}

    public static function none(): self
    {
        return new self();
    }

    public static function forHeader(string $header): self
    {
        return new self($header);
    }

    /**
     * The visitor's address under this rule, or null when the rule trusts no header.
     */
    public function sourceOf(Request $request): string|null
    {
        if ($this->header === null) {
            return null;
        }

        $address = trim((string) $request->headers->get($this->header));

        if ($this->hasInvalidAddress($address)) {
            return null;
        }

        return $address;
    }

    private function hasInvalidAddress(string $address): bool
    {
        return filter_var($address, FILTER_VALIDATE_IP) === false;
    }
}
