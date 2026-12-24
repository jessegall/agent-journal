<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;

/**
 * Which version of an integration is undone, so one that came after it is never undone in its place.
 */
final class RestoreIntegrationDefinitionData extends CommandData
{
    public function __construct(public readonly int $version) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int $version): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
