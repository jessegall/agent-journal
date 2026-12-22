<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use App\Engine\Shell\Attributes\PlainCommand;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a background process is made with: what it is for and its command.
 */
final class CreateBackgroundProcessData extends CommandData
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(4000), PlainCommand]
        public readonly string $command,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $name, string $command): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
