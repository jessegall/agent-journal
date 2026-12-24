<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Optional;

/**
 * The version of a docked card the page showed when its close button was pressed; none for an agent, which closes the
 * card as it is.
 */
final class UndockItemData extends CommandData
{
    public function __construct(
        #[Min(1)]
        public readonly int|Optional $version,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int|Optional $version = new Optional()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * An agent closes the card its tool names.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        return self::new();
    }
}
