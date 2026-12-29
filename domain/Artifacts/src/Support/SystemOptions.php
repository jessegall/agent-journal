<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Http\Data\SystemOptionData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactSystemChoice;

/**
 * The design systems a person can choose, after a first one that chooses none of its own.
 */
final readonly class SystemOptions
{
    /**
     * @param  Actor  $person
     * @param  string  $none
     * @return list<SystemOptionData>
     */
    public function for(Actor $person, string $none): array
    {
        $systems = Artifact::query()->visibleTo($person)->forType(ArtifactType::System)->where('version', '>', 0)
            ->orderBy('title')->limit(ArtifactLimits::CHOICE_LIMIT)->get();

        $options = $systems->map(
            static fn (Artifact $system): SystemOptionData => new SystemOptionData($system->id, $system->title),
        );

        return [new SystemOptionData('', $none), ...$options->values()->all()];
    }

    /**
     * The id of the system chosen for the scope; an empty text when none is.
     */
    public function chosenIn(string $scope): string
    {
        return ArtifactSystemChoice::query()->inScope($scope)->first()->artifact_id ?? '';
    }
}
