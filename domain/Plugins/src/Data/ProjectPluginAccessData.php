<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Whether the owner of a project may apply a reviewed update of its plugin within the permissions it holds, set on the
 * revision of the project's grant the owner saw.
 */
final class ProjectPluginAccessData extends CommandData
{
    public function __construct(
        public readonly bool $managersMayUpdate,
        #[Min(0)]
        public readonly int $seenRevision,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(bool $managersMayUpdate, int $seenRevision): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
