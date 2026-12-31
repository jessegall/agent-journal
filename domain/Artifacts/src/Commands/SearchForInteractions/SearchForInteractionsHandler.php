<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SearchForInteractions;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\InteractionFinder;

#[Handles(SearchForInteractionsCommand::class)]
final readonly class SearchForInteractionsHandler extends CommandHandler
{
    public function __construct(private InteractionFinder $interactions) {}

    /**
     * Keeps what the version holds to play, when it is still there.
     */
    public function handle(SearchForInteractionsCommand $command): void
    {
        $version = ArtifactVersion::queryUnder(Artifact::query())->whereKey($command->versionId)->first();

        if ($version === null) {
            return;
        }

        $digests = $version->digests();
        $screens = $version->screenNames();

        $version->noteInteractions($this->interactions->searched($version->root->type, $digests, $screens));
    }
}
