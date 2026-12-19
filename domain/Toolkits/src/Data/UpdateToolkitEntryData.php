<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * The next revision of a local toolkit: the version it was made from, its name, which it keeps when none is given, the
 * toolkits and tools in it, each by its key or as key@version, and the fingerprint of the review its author saw; an
 * agent gives none.
 */
final class UpdateToolkitEntryData extends CommandData
{
    /**
     * @param  int  $version
     * @param  string|Optional  $name
     * @param  list<string>  $contents
     * @param  string|Optional  $preview
     */
    public function __construct(
        #[Min(1)]
        public readonly int $version,
        #[Present, Max(1000)]
        public readonly array $contents,
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Present]
        public readonly string|Optional $preview = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  int  $version
     * @param  list<string>  $contents
     * @param  string|Optional  $name
     * @param  string|Optional  $preview
     * @return static
     */
    public static function new(
        int $version,
        array $contents,
        string|Optional $name = new Optional(),
        string|Optional $preview = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
