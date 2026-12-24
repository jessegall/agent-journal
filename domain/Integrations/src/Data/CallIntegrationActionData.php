<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;

/**
 * The action offered to the agent and the values it sends.
 */
final class CallIntegrationActionData extends CommandData
{
    /**
     * @param  array<array-key, mixed>  $arguments
     */
    public function __construct(
        public readonly string $action,
        public readonly array $arguments = [],
    ) {}
}
