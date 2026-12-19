<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * Whether the card is pinned, with the version of the card the page showed.
 */
final class UpdateDockItemData extends CommandData
{
    public function __construct(
        #[Min(1)]
        public readonly int $version,
        public readonly DockItemPinData $state,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(int $version, DockItemPinData $state): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
