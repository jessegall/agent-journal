<?php

declare(strict_types=1);

namespace Domain\Artifacts\Data;

use App\Engine\Data\Attributes\OneLine;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Enums\ArtifactType;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new artifact is made with.
 */
final class CreateArtifactData extends CommandData
{
    /**
     * @param  ArtifactType  $type
     * @param  string  $title
     * @param  Option<string>  $summary
     * @param  Option<string>  $projectKey  the project it was made for, kept as plain text
     */
    public function __construct(
        public readonly ArtifactType $type,
        #[Trimmed]
        #[Filled, Max(200), OneLine]
        public readonly string $title,
        #[Max(400), OneLine]
        public readonly Option $summary = new None(),
        #[Max(100)]
        public readonly Option $projectKey = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  ArtifactType  $type
     * @param  string  $title
     * @param  string|Option<string>|null  $summary
     * @param  string|Option<string>|null  $projectKey
     * @return static
     */
    public static function new(
        ArtifactType $type,
        string $title,
        string|Option|null $summary = null,
        string|Option|null $projectKey = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
