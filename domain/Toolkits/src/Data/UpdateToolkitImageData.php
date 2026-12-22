<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to an image, saved at once and built only when Build is pressed; a field left out is not changed.
 */
final class UpdateToolkitImageData extends CommandData
{
    /**
     * @param  string|Optional  $name
     * @param  list<string>|Optional  $toolkits  each toolkit by its key, in the order the image shows them
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(100)]
        public readonly array|Optional $toolkits = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string|Optional  $name
     * @param  list<string>|Optional  $toolkits
     * @return static
     */
    public static function new(
        string|Optional $name = new Optional(),
        array|Optional $toolkits = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
