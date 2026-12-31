<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Optional;

/**
 * How a child agent works: in its parent's folder, only reading, or in a copy of its own, and the project and commit
 * its parent named.
 */
final class StartAgentCheckoutData extends CommandData
{
    public function __construct(
        public readonly WorkspaceMode $mode,
        public readonly string|Optional $project = new Optional(),
        public readonly string|Optional $commit = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        WorkspaceMode $mode,
        string|Optional $project = new Optional(),
        string|Optional $commit = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
