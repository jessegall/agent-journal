<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A fresh token of the account's own identity, with the fingerprint of the reads the user approved and of the reads
 * the account held when the page was shown; none for an account whose reads were never approved.
 */
final class RenewIntegrationAccountData extends CommandData
{
    /**
     * @param  string  $token
     * @param  string  $approval
     * @param  Option<string>  $previous
     */
    public function __construct(
        #[Max(255)]
        #[SensitiveParameter]
        public readonly string $token,
        #[Max(64)]
        public readonly string $approval,
        #[Max(64)]
        public readonly Option $previous,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $token
     * @param  string  $approval
     * @param  Option<string>  $previous
     */
    public static function new(string $token, string $approval, Option $previous = new None()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
