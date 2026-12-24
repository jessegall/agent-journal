<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use SensitiveParameter;

/**
 * The sealed sign-in an account gets in the place of the one that ended.
 */
final class RenewSignInData extends CommandData
{
    /**
     * @param  string  $previousReference  the reference of the sign-in that ended
     * @param  string  $reference
     * @param  Option<string>  $keyToken  the saved key it points at
     */
    public function __construct(
        #[SensitiveParameter]
        public readonly string $previousReference,
        #[SensitiveParameter]
        public readonly string $reference,
        public readonly Option $keyToken = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $previousReference
     * @param  string  $reference
     * @param  string|Option<string>|null  $keyToken
     * @return static
     */
    public static function new(
        string $previousReference,
        string $reference,
        string|Option|null $keyToken = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
