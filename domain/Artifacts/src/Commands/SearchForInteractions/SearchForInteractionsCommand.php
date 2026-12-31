<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SearchForInteractions;

use Domain\Artifacts\Commands\ArtifactCommand;

/**
 * Has a version of before searched for anything to play, and keeps what was found.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class SearchForInteractionsCommand extends ArtifactCommand
{
    public function __construct(public string $versionId) {}
}
