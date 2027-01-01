<?php

declare(strict_types=1);

namespace Domain\Questions\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\ArtifactFilters;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Contracts\ArtifactContract;
use Domain\Artifacts\Contracts\ArtifactsApi;
use Domain\Questions\Contracts\RevisionedShownSource;
use Domain\Questions\Dto\ShownRecord;
use Domain\Questions\Enums\ShownType;
use Domain\Questions\Exceptions\QuestionRefused;
use Override;

/**
 * Lets an artifact be shown by a question, as a line that opens it.
 */
#[RequiresOptionalDomain(ArtifactsDomain::class)]
final readonly class ShownArtifactSource implements RevisionedShownSource
{
    public function __construct(private ArtifactsApi $artifacts) {}

    /**
     * The type of record it shows.
     */
    #[Override]
    public function type(): string
    {
        return 'artifact';
    }

    /**
     * The artifact the actor may read, as a question shows it.
     */
    #[Override]
    public function shownTo(string $id, Actor $actor): Option
    {
        return Option::fromValue($this->artifacts->findArtifacts(ArtifactFilters::visibleTo($actor)->only($id))->first())
            ->map(self::shownAtVersion(...));
    }

    /**
     * The page of one version of an artifact.
     */
    #[Override]
    public function revisionAddress(string $id, int $revision): string
    {
        return route('artifacts.version', [$id, $revision]);
    }

    /**
     * The pages of the artifacts still there.
     */
    #[Override]
    public function addressesOf(array $ids): array
    {
        $addresses = [];

        foreach ($this->artifacts->findArtifacts(ArtifactFilters::all()->only($ids))->keys() as $id) {
            $addresses[$id] = new Some(route('artifacts.show', $id));
        }

        return $addresses;
    }

    /**
     * The artifact at its newest version, refused while it has none.
     */
    private static function shownAtVersion(ArtifactContract $artifact): ShownRecord
    {
        if ($artifact->version === 0) {
            throw QuestionRefused::notPublished("artifact:{$artifact->id}");
        }

        return new ShownRecord(ShownType::Artifact, revision: new Some($artifact->version));
    }
}
