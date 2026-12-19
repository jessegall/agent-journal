<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * A new local entry: its name, and the toolkits and tools in it, each by its key or as key@version, or for a new tool
 * what it is made of; and the fingerprint of the review its author saw, which an agent does not give.
 */
final class CreateToolkitEntryData extends CommandData
{
    /**
     * @param  string  $name
     * @param  list<string>  $contents  empty for a new tool
     * @param  NewToolData|Optional  $tool  left out for a new toolkit
     * @param  string|Optional  $preview
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        #[Present, Max(1000)]
        public readonly array $contents,
        public readonly NewToolData|Optional $tool = new Optional(),
        #[Present]
        public readonly string|Optional $preview = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  list<string>  $contents
     * @param  NewToolData|Optional  $tool
     * @param  string|Optional  $preview
     * @return static
     */
    public static function new(
        string $name,
        array $contents,
        NewToolData|Optional $tool = new Optional(),
        string|Optional $preview = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
