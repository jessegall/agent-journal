<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Commands\RenameArtifact\RenameArtifactCommand;
use Domain\Artifacts\Commands\RestoreArtifactVersion\RestoreArtifactVersionCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Data\RenameArtifactData;
use Domain\Artifacts\Models\Artifact;
use Generator;

/**
 * Makes what happens to an artifact happen.
 */
trait MakesArtifactEvents
{
    /**
     * A design that gets another title, summary and version, and is restored, and another that is deleted.
     *
     * @return Generator<int, string>
     */
    private function artifactEvents(PageEvent $event): Generator
    {
        $artifactId = $event->idOf('artifact')->getOrCall($this->artifact(...));

        yield 'an artifact is made';

        $this->dispatch(new RenameArtifactCommand($artifactId, RenameArtifactData::new('Other screens')));

        yield 'an artifact gets another title';

        $this->dispatch(new RenameArtifactCommand($artifactId, RenameArtifactData::new('Other screens', 'All.')));

        yield 'an artifact gets a summary';

        $version = Artifact::query()->findOrFail($artifactId)->version;

        $this->publish($this->viewer(), $artifactId, $version, [
            [
                'path' => 'screens/home.html',
                'text' => '<h1>One more time</h1>',
            ],
        ]);

        yield 'an artifact gets a version';

        $this->dispatch(new RestoreArtifactVersionCommand($artifactId, 1, $version + 1));

        yield 'an earlier version is restored';

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new()));

        yield 'the design system of the journal changes';

        $this->dispatch(new DeleteArtifactCommand($this->artifact()));

        yield 'another artifact is deleted';
    }
}
