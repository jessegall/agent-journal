<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Artifacts\Contracts\ArtifactProjectSource;
use Domain\Projects\Contracts\ProjectFinder;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The names of the journal's projects.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class ProjectNames implements ArtifactProjectSource
{
    public function __construct(private ProjectFinder $projects) {}

    #[Override]
    public function names(): array
    {
        return array_column($this->projects->choices(), 'label', 'value');
    }
}
