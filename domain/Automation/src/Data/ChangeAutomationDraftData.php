<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\Attributes\ForgetsNulls;
use App\Engine\Data\CommandData;

/**
 * The fields of a draft that change, and no others. A field that is null is forgotten.
 */
final class ChangeAutomationDraftData extends CommandData
{
    /**
     * @param  array<string, mixed>  $fields
     */
    public function __construct(
        #[ForgetsNulls]
        #[RawData('a draft as it was filled in')]
        public readonly array $fields = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  array<string, mixed>  $fields
     * @return static
     */
    public static function new(array $fields): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
