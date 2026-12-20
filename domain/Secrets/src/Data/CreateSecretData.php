<?php

declare(strict_types=1);

namespace Domain\Secrets\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Secrets\Exceptions\SecretRefused;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new secret is saved with.
 */
final class CreateSecretData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(80)]
        public readonly string $name,
        #[SensitiveParameter]
        public readonly SecretValueData $secret,
    ) {}

    /**
     * The values, checked by their rules; refused when the name shows the value.
     */
    public static function new(string $name, SecretValueData $secret): static
    {
        if (str_contains($name, $secret->value)) {
            throw SecretRefused::valueInName();
        }

        return self::validateAndCreate(get_defined_vars());
    }
}
