<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\IssueArtifactLink;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\ArtifactLinkReceiptData;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Models\Artifact;

/**
 * Gives an artifact its link to the reviewed copy, in place of the one it had.
 *
 * @extends ArtifactCommand<ArtifactLinkReceiptData>
 */
final readonly class IssueArtifactLinkCommand extends ArtifactCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public LinkIssue $issue,
    ) {}
}
