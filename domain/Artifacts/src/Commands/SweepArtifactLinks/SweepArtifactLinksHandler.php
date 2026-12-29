<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\SweepArtifactLinks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Enums\LinkEndReason;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkEnder;
use Generator;

#[Handles(SweepArtifactLinksCommand::class)]
final readonly class SweepArtifactLinksHandler extends CommandHandler
{
    private const int ROUND_LIMIT = 100;

    public function __construct(private LinkEnder $ender) {}

    /**
     * Ends the expired links and deletes the reviews that are over, a bounded number of each.
     *
     * @param  SweepArtifactLinksCommand  $command
     * @return Generator<int, RemoveReleaseFolder>
     */
    public function handle(SweepArtifactLinksCommand $command): Generator
    {
        yield from $this->ender->end(ArtifactLink::query()->expired(), LinkEndReason::Expired);

        yield from $this->ender->discard(
            ArtifactRelease::query()->abandoned()->limit(self::ROUND_LIMIT)->textsOf('id'),
        );
    }
}
