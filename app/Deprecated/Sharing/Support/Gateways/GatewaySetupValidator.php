<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Gateways;

/**
 * Whether a gateway can open endpoints with a configuration, and the plain sentences the owner reads for each piece
 * that is missing.
 *
 * @deprecated
 */
final readonly class GatewaySetupValidator
{
    /**
     * @param  list<string>  $problems
     */
    public function __construct(public array $problems) {}

    public static function passed(): self
    {
        return new self([]);
    }

    public function isComplete(): bool
    {
        return $this->problems === [];
    }
}
