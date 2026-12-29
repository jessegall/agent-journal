<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PrepareArtifactRelease;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Jobs\RemoveReleaseFolder;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\LinkEnder;
use Domain\Artifacts\Support\LinkSharer;
use Domain\Artifacts\Support\ReleaseRules;
use Generator;

#[Handles(PrepareArtifactReleaseCommand::class)]
final readonly class PrepareArtifactReleaseHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer, private ReleaseRules $rules, private LinkEnder $ender) {}

    /**
     * Starts the copy for the address links open at now, as the one review the artifact has open.
     *
     * @param  PrepareArtifactReleaseCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     * @return Generator<mixed, RemoveReleaseFolder|MakeArtifactRelease, mixed, ArtifactRelease>
     */
    public function handle(PrepareArtifactReleaseCommand $command, Actor $actor, Artifact $artifact): Generator
    {
        $person = $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());
        $version = $artifact->versionNumbered($command->version)
            ->getOrThrow(ArtifactRefused::versionMissing($command->version));

        $address = ArtifactLinkLease::runningAddress()->getOrThrow(LinkRefused::noAddress());

        yield from $this->ender->discard($this->givenUp($artifact->id, $command->replaces));

        $release = ArtifactRelease::create(
            $artifact,
            $person,
            $version->number,
            $address,
            $this->rules->number(),
            $this->rules->privateNumber(),
        );

        yield new MakeArtifactRelease($release->id);

        return $release;
    }

    /**
     * The reviews of the artifact that make way: the one the person gave up and those whose time is over.
     *
     * @param  string  $artifactId
     * @param  Option<string>  $replaces
     * @return list<string>
     */
    private function givenUp(string $artifactId, Option $replaces = new None()): array
    {
        $over = ArtifactRelease::query()->forArtifact($artifactId)->pending()->abandoned()->pluck('id')->all();

        foreach ($replaces as $releaseId) {
            $named = ArtifactRelease::query()->forArtifact($artifactId)->pending()->whereKey($releaseId)->pluck('id');

            return array_values(array_unique([...$over, ...$named->all()]));
        }

        return array_values($over);
    }
}
