<?php

declare(strict_types=1);

namespace App\Sharing\Dtos\Support;

/**
 * The gateway configuration a caller asks about, by its id.
 */
final readonly class GatewayConfigurationSelection
{
    public function __construct(public string $configurationId) {}
}
