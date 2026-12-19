<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new inbox is made with.
 */
final class CreateInboxData extends CommandData
{
    public function __construct(
        #[Max(120)]
        public readonly string $label,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $label): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
