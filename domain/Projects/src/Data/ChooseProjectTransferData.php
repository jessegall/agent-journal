<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;

/**
 * One file of a transfer's preview, and whether the owner moves it or leaves it out.
 */
final class ChooseProjectTransferData extends CommandData
{
    public function __construct(
        #[Filled]
        public readonly string $path,
        public readonly bool $isChosen,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $path, bool $isChosen): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
