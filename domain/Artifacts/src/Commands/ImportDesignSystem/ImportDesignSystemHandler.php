<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ImportDesignSystem;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Artifacts\Data\CreateArtifactData;
use Domain\Artifacts\Data\NextVersionData;
use Domain\Artifacts\Data\VersionInteractionsData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Jobs\DockNewArtifact;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\ArtifactVersionWriter;
use Domain\Artifacts\Support\DesignSystemService;
use Domain\Artifacts\Support\StillRules;
use Generator;

#[Handles(ImportDesignSystemCommand::class)]
final readonly class ImportDesignSystemHandler extends CommandHandler
{
    public function __construct(
        private ActorUserReader $users,
        private ArtifactVersionWriter $versions,
        private DesignSystemService $choosing,
        private StillRules $rules,
    ) {}

    /**
     * Makes the artifact, its first version and the choice of the journal together.
     *
     * @param  ImportDesignSystemCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, DockNewArtifact|MakeStillScreens, mixed, Artifact>
     */
    public function handle(ImportDesignSystemCommand $command, Actor $actor): Generator
    {
        $data = CreateArtifactData::new(type: ArtifactType::System, title: $command->title);
        $artifact = Artifact::create($actor, $this->users->userIdOf($actor->actorId()), $data);

        yield new DockNewArtifact($artifact->id);

        $next = NextVersionData::from([
            'basedOn' => 0,
            'change' => __('artifacts.version.brought_in'),
        ]);

        $version = $this->versions->next($artifact, $actor, $next);

        ArtifactFile::carry([], $version, ArtifactFile::attachStaged($version, $actor, $command->files));

        $artifact->announceVersion();

        if ($version->addScreens($command->screens, $this->rules->number())) {
            yield new MakeStillScreens($version->actor_id);
        }

        // A design system is not played.
        $version->noteInteractions(VersionInteractionsData::from(['isInteractive' => false]));

        if ($command->isDefault) {
            $this->choosing->choose(ArtifactSystemChoice::JOURNAL, $actor, new Some($artifact->id));
        }

        return $artifact;
    }
}
