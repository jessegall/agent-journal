<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Domain\Integrations\Enums\IntegrationProvider;
use Spatie\LaravelData\Data;

/**
 * What a new integration account is made with.
 */
final class CreateIntegrationAccountData extends Data
{
    public function __construct(public readonly IntegrationProvider $provider) {}
}
