<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Domain\Integrations\Enums\IntegrationChangeStatus;

/**
 * What came of a change that was sent.
 */
final class FinishIntegrationChangeData extends CommandData
{
    /**
     * @param  IntegrationChangeStatus  $outcome
     * @param  string  $output  what the service gave back, or why nothing came
     */
    public function __construct(
        public readonly IntegrationChangeStatus $outcome,
        public readonly string $output,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(IntegrationChangeStatus $outcome, string $output): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
