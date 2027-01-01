<?php

declare(strict_types=1);

namespace Domain\Artifacts;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ById;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Options\Some;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Artifacts\Commands\EndArtifactLinks\EndArtifactLinksCommand;
use Domain\Artifacts\Commands\PauseArtifactLinks\PauseArtifactLinksCommand;
use Domain\Artifacts\Contracts\ArtifactContract;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Override;

/**
 * The reads and writes of the artifacts for other domains.
 */
final readonly class ArtifactsApi implements Contracts\ArtifactsApi
{
    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findArtifacts(
        ArtifactFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        $filters->assertBounded();

        return $format->read(
            $filters,
            Artifact::query(),
            static fn (Artifact $artifact): ArtifactContract => $artifact->asResource(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function findLinks(
        ArtifactLinkFilters $filters,
        ResultFormat $format = new ById(),
    ): Collection|LengthAwarePaginator|array {
        return $format->read(
            $filters,
            ArtifactLink::query(),
            static fn (ArtifactLink $link): string => $link->artifact_id,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endTunnelLinks(): void
    {
        $this->commands->dispatch(new EndArtifactLinksCommand(LinkEndReason::AddressLeft, new Some(LinkDoor::Tunnel)));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pauseTunnelLinks(): void
    {
        $this->commands->dispatch(new PauseArtifactLinksCommand(new Some(LinkDoor::Tunnel)));
    }
}
