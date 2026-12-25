<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Domain\Integrations\Enums\UpdateUse;
use Spatie\LaravelData\Attributes\Validation\Enum;

/**
 * Whether updates of the journal may fetch its private code with an account: allowed or refused.
 */
final class SetUpdateUseData extends CommandData
{
    public function __construct(
        #[Enum(UpdateUse::class, only: [UpdateUse::Allowed, UpdateUse::Refused])]
        public readonly UpdateUse $use,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(UpdateUse $use): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
