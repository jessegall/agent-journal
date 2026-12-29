<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\Attributes\OneLine;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The new title of an artifact, and its new summary when one is given.
 */
final class RenameArtifactData extends CommandData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $summary  none leaves the summary as it is
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(200), OneLine]
        public readonly string $title,
        #[Max(400), OneLine]
        public readonly Option $summary = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $title
     * @param  string|Option<string>|null  $summary
     * @return static
     */
    public static function new(string $title, string|Option|null $summary = null): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
