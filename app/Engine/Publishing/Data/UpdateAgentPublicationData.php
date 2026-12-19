<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Data;

use App\Engine\Data\CommandData;

/**
 * Why the delivery an agent's files were requested for failed.
 */
final class UpdateAgentPublicationData extends CommandData
{
    public function __construct(
        public readonly int $requestNumber,
        public readonly string $deliveryFailure,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int $requestNumber, string $deliveryFailure): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
