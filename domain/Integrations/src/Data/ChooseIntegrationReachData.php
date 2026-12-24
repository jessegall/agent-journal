<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Domain\Integrations\Enums\IntegrationReach;

/**
 * Where the agents that may use an integration work.
 */
final class ChooseIntegrationReachData extends CommandData
{
    public function __construct(
        public readonly IntegrationReach $reach,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(IntegrationReach $reach): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
