<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;
use Domain\Chat\Enums\DockItemCloser;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Optional;

/**
 * Who closes a docked card, and the version the page showed when a button on it was pressed; none for an agent, which
 * closes the card as it is.
 */
final class UndockItemData extends CommandData
{
    public function __construct(
        #[Min(1)]
        public readonly int|Optional $version,
        public readonly DockItemCloser $closer,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(DockItemCloser $closer, int|Optional $version = new Optional()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * An agent closes the card its tool names.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        return self::new(DockItemCloser::Agent);
    }
}
