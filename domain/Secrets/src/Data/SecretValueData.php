<?php

declare(strict_types=1);

namespace Domain\Secrets\Data;

use App\Engine\Data\CommandData;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * The value of a secret as its owner typed it: one line, with the spaces around it.
 */
final class SecretValueData extends CommandData
{
    /**
     * One line of text.
     */
    private const string LINE = '/\A[^\x00\r\n]+\z/';

    public function __construct(
        #[SensitiveParameter]
        #[Filled, Max(1000), Regex(self::LINE)]
        public readonly string $value,
    ) {}

    /**
     * The value, checked by its rules.
     */
    public static function new(#[SensitiveParameter] string $value): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
