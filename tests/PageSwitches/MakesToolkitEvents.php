<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Commands\DeclineImageProposal\DeclineImageProposalCommand;
use Domain\Toolkits\Commands\DeleteToolkitImage\DeleteToolkitImageCommand;
use Domain\Toolkits\Commands\UpdateToolkitEntry\UpdateToolkitEntryCommand;
use Domain\Toolkits\Commands\UpdateToolkitImage\UpdateToolkitImageCommand;
use Domain\Toolkits\Data\DeclineImageProposalData;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Data\UpdateToolkitImageData;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\ProposesImageTools;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\WorksToolkitAttempts;
use Generator;

/**
 * Makes what happens to the toolkits, their images and their builds happen.
 */
trait MakesToolkitEvents
{
    use ProposesImageTools;
    use RequestsToolkitBuilds;
    use SeedsToolkitEntries;
    use WorksToolkitAttempts;

    /**
     * A toolkit of the user that is made, renamed and archived.
     *
     * @return Generator<int, string>
     */
    private function toolkitEntryEvents(): Generator
    {
        $this->toolkitEntry('php-toolkit');

        $entry = $this->createEntry("mine-{$this->made}-".count($this->raisedNames), $this->kitValue([]));

        yield 'a toolkit is made';

        $this->dispatch(new UpdateToolkitEntryCommand($entry->id, $this->renamed($entry, 'Another kit')));

        yield 'a toolkit gets another name';

        $version = ToolkitEntry::query()->findOrFail($entry->id)->version;

        $this->dispatch(new ArchiveToolkitEntryCommand($entry->id, ToolkitVersionData::new($version)));

        yield 'a toolkit is archived';
    }

    /**
     * An image that is renamed and gets other toolkits, and another that is deleted.
     *
     * @return Generator<int, string>
     */
    private function toolkitImageEvents(PageEvent $event): Generator
    {
        $this->useDockerStandIn();

        $imageId = $event->idOf('image')->getOrCall($this->image(...));

        yield 'an image is made';

        $this->dispatch(new UpdateToolkitImageCommand($imageId, UpdateToolkitImageData::new(name: 'Another image')));

        yield 'an image gets another name';

        $this->toolkitEntry('python-toolkit');

        $data = UpdateToolkitImageData::new(toolkits: ['python-toolkit']);

        $this->dispatch(new UpdateToolkitImageCommand($imageId, $data));

        yield 'an image gets other toolkits';

        $this->buildImage($this->storedImageOf($imageId)->asResource());

        yield 'an image is built';

        $this->dispatch(new DeleteToolkitImageCommand($this->createImage('Spare image')->id));

        yield 'another image is deleted';
    }

    /**
     * A tool an agent proposes for the image, which a person declines.
     *
     * @return Generator<int, string>
     */
    private function toolkitImageProposalEvents(PageEvent $event): Generator
    {
        $imageId = $event->idOf('image')->getOrCall($this->image(...));
        $proposal = $this->propose($this->agentActor(), $this->storedImageOf($imageId)->asResource());

        yield 'an agent proposes a tool';

        $this->dispatch(new DeclineImageProposalCommand($proposal->id, DeclineImageProposalData::new()));

        yield 'the tool is declined';
    }

    /**
     * A build a worker claims, checks and ends, and which is retried.
     *
     * @return Generator<int, string>
     */
    private function toolkitBuildEvents(): Generator
    {
        $this->useDockerStandIn();
        $this->toolkitEntry('search');
        $this->observeTarget('claude');
        $this->requestBuild(['search@1']);

        $build = $this->buildsOf(['search@1'])->sole();

        yield 'a build is requested';

        $this->claim($build, 'secret-1');

        yield 'a worker takes a build';

        $this->finishStep($build, 1, 'secret-1', 'step-1');

        yield 'a step of a build ends';

        $this->finish($build, 1, 'secret-1', hasFailedInstall: true);

        yield 'a build fails';

        $this->retryBuild($build);

        yield 'a build is tried again';
    }

    /**
     * The next revision of the toolkit under another name, reviewed as the catalogue stands now.
     */
    private function renamed(ToolkitEntry $entry, string $name): UpdateToolkitEntryData
    {
        $fields = [
            'version' => $entry->version,
            'name' => $name,
            'contents' => [],
        ];

        $resource = $entry->asResource();
        $change = $this->app->make(ToolkitDrafter::class)->changeOf(
            $resource,
            UpdateToolkitEntryData::validateAndCreate($fields),
        );
        $review = $this->app->make(EntryReviewer::class)->change($resource, $change);

        return UpdateToolkitEntryData::validateAndCreate([...$fields, 'preview' => $review->fingerprint]);
    }
}
