<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Enums\TransferDirection;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * Which way files should move and the file list the linked machine printed.
 */
final class CreateProjectTransferData extends CommandData
{
    public function __construct(
        public readonly TransferDirection $direction,
        #[Filled, Max(16777216)]
        public readonly string $machineList,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(TransferDirection $direction, string $machineList): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
