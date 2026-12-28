<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;

/**
 * What an import is made again with: the new work that fills the project.
 */
final class RenewRepositoryImportData extends CommandData
{
    public function __construct(
        public readonly string $fillId,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $fillId): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
