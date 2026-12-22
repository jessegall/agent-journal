<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * A new image: its name, and the toolkits it starts with, each by its key.
 */
final class CreateToolkitImageData extends CommandData
{
    /**
     * @param  string  $name
     * @param  list<string>  $toolkits
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        #[Max(100)]
        public readonly array $toolkits = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  list<string>  $toolkits
     * @return static
     */
    public static function new(string $name, array $toolkits = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
