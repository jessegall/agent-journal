<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\PublishArtifact;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Artifacts\Data\NextVersionData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Support\ArtifactVersionFiles;
use Domain\Artifacts\Support\ArtifactVersionWriter;

#[Handles(PublishArtifactCommand::class)]
final readonly class PublishArtifactHandler extends CommandHandler
{
    public function __construct(private ArtifactVersionWriter $versions, private ArtifactVersionFiles $files) {}

    /**
     * Makes the next version from the files of the one it is based on and those of the command.
     */
    public function handle(PublishArtifactCommand $command, Artifact $artifact, Actor $actor): Artifact
    {
        $base = $artifact->filesAt($command->basedOn)->all();
        $next = new NextVersionData($command->basedOn, $command->change);
        $version = $this->versions->next($artifact, $actor, $next);
        $carried = $this->files->carriedOf($command, $base);
        $attached = $this->files->attach($command, $artifact, $actor, $version);

        ArtifactFile::carry($carried, $version, $attached);

        $artifact->announceVersion();

        return $artifact;
    }
}
