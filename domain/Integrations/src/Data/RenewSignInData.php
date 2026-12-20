<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use SensitiveParameter;

/**
 * The sealed sign-in an account gets in the place of the one that ended.
 */
final class RenewSignInData extends CommandData
{
    /**
     * @param  string  $previousReference  the reference of the sign-in that ended
     * @param  string  $reference
     */
    public function __construct(
        #[SensitiveParameter]
        public readonly string $previousReference,
        #[SensitiveParameter]
        public readonly string $reference,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $previousReference, string $reference): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
