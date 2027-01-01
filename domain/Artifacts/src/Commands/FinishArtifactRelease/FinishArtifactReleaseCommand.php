<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\FinishArtifactRelease;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Dto\ReleasePlay;
use Domain\Artifacts\Dto\ReleaseScreen;

/**
 * Keeps the files that were made of a frozen copy, so it can be reviewed.
 *
 * @extends ArtifactCommand<void>
 */
#[InternalCommand]
final readonly class FinishArtifactReleaseCommand extends ArtifactCommand
{
    /**
     * @param  string  $releaseId
     * @param  list<ReleaseScreen>  $screens
     * @param  Option<ReleasePlay>  $play
     */
    public function __construct(public string $releaseId, public array $screens, public Option $play = new None()) {}
}
