<?php

declare(strict_types=1);

namespace Domain\Artifacts\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An artifact system choice as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ArtifactSystemChoiceResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $artifactId
     * @param  string  $scope
     * @param  int  $version
     * @param  string  $chosenBy
     * @param  Option<int>  $rulesVersion
     * @param  Option<string>  $rulesBy
     * @param  Option<Carbon>  $rulesAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $artifactId,
        public readonly string $scope,
        public readonly int $version,
        public readonly string $chosenBy,
        public readonly Option $rulesVersion,
        public readonly Option $rulesBy,
        public readonly Option $rulesAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}
}
