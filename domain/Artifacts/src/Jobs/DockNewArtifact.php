<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Artifacts\Models\Artifact;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Override;

/**
 * Docks a new artifact in the chat its maker works in.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewArtifact implements Job
{
    use DocksNewRecord;

    public function __construct(public string $artifactId) {}

    /**
     * The new artifact.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(Artifact::class, $this->artifactId);
    }
}
