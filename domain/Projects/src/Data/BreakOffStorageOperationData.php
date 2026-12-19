<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;

/**
 * Why a try of a project's storage work broke off.
 */
final class BreakOffStorageOperationData extends CommandData
{
    /**
     * @param  string  $error  the error the try broke off on, as the server gave it
     */
    public function __construct(
        public readonly string $error,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $error): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
