<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Sharing\Dto\LinkAddress;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Artifacts\Commands\ChooseJournalDesignSystem\ChooseJournalDesignSystemCommand;
use Domain\Artifacts\Commands\DeleteArtifact\DeleteArtifactCommand;
use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Commands\MarkVisitorCommentsNoticed\MarkVisitorCommentsNoticedCommand;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Commands\RenameArtifact\RenameArtifactCommand;
use Domain\Artifacts\Commands\RenewArtifactLinkLease\RenewArtifactLinkLeaseCommand;
use Domain\Artifacts\Commands\RestoreArtifactVersion\RestoreArtifactVersionCommand;
use Domain\Artifacts\Data\ChooseSystemData;
use Domain\Artifacts\Data\RenameArtifactData;
use Domain\Artifacts\Dto\LinkIssue;
use Domain\Artifacts\Enums\LinkLifetime;
use Domain\Artifacts\Jobs\MakeArtifactRelease;
use Domain\Artifacts\Jobs\MakeStillScreens;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLinkLease;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseRules;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes what happens to an artifact happen.
 */
trait MakesArtifactEvents
{
    /**
     * A visitor writes a comment and the journal notices it.
     *
     * @return Generator<int, string>
     */
    #[WritesRecords('a comment written by the public viewer')]
    private function visitorCommentEvents(PageEvent $event): Generator
    {
        $artifactId = $event->idOf('artifact')->getOrCall($this->artifact(...));

        DB::table('artifact_visitor_comments')->insert([
            'id' => (string) Str::ulid(),
            'artifact_id' => $artifactId,
            'version' => 1,
            'name' => 'Noa',
            'body' => 'A comment.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->dispatch(new MarkVisitorCommentsNoticedCommand($artifactId));

        yield 'a visitor comment is noticed';
    }

    /**
     * A design that gets another title, summary and version, and is restored, and another that is deleted.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function artifactEvents(PageEvent $event): Generator
    {
        $artifactId = $event->idOf('artifact')->getOrCall($this->artifact(...));

        yield 'an artifact is made';

        $this->makeScreens();

        yield 'the screens of a version are made';

        if ($event->group() === 'ArtifactReviewEvent') {
            $this->prepareCopy($artifactId);

            yield 'a copy is prepared to be shared';
        }

        if ($event->group() === 'ArtifactLinkEvent') {
            $this->shareByLink($artifactId);

            yield 'a link is made';

            $this->dispatch(new EndArtifactLinkCommand($artifactId, 1));

            yield 'the link is ended';
        }

        $this->dispatch(new RenameArtifactCommand($artifactId, RenameArtifactData::new('Other screens')));

        yield 'an artifact gets another title';

        $this->dispatch(new RenameArtifactCommand($artifactId, RenameArtifactData::new('Other screens', 'All.')));

        yield 'an artifact gets a summary';

        $version = Artifact::query()->findOrFail($artifactId)->version;

        if (in_array($artifactId, $this->designSystems, true)) {
            $this->publishNewSystem($artifactId, $version);
        } else {
            $this->publish($this->viewer(), $artifactId, $version, [
                [
                    'path' => 'screens/home.html',
                    'text' => '<h1>One more time</h1>',
                ],
            ]);
        }

        yield 'an artifact gets a version';

        $this->makeScreens();

        yield 'the screens of the new version are made';

        $this->dispatch(new RestoreArtifactVersionCommand($artifactId, 1, $version + 1));

        yield 'an earlier version is restored';

        if (in_array($artifactId, $this->designSystems, true)) {
            $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new($artifactId)));

            yield 'the design system is chosen for the journal';
        }

        $this->dispatch(new ChooseJournalDesignSystemCommand(ChooseSystemData::new()));

        yield 'the design system of the journal changes';

        $this->dispatch(new DeleteArtifactCommand($this->artifact()));

        yield 'another artifact is deleted';
    }

    /**
     * Leases an address and starts a copy of the first version for it.
     */
    private function prepareCopy(string $artifactId): void
    {
        $rules = $this->app->make(ReleaseRules::class)->number();
        $address = new LinkAddress('https://journal.example', LinkDoor::Direct);
        $revision = ArtifactLinkLease::currentRevision();

        $oldest = ReleaseRules::OLDEST_SAFE_COPY;

        $this->dispatch(new RenewArtifactLinkLeaseCommand($address, $rules, 60, $revision, 'fixture', $oldest));
        $this->dispatch(new PrepareArtifactReleaseCommand($artifactId, 1));
    }

    /**
     * Makes the copy, whose job waits in the queue, and the link that shows it.
     */
    private function shareByLink(string $artifactId): void
    {
        $this->prepareCopy($artifactId);

        // The copy waits for screens that are not drawn yet, so they are drawn and the copy is tried again.
        foreach (range(1, 2) as $try) {
            $this->makeScreens();

            foreach (Queue::pushed(MakeArtifactRelease::class) as $job) {
                $this->app->call([$job, 'handle']);
            }
        }

        $release = ArtifactRelease::query()->forArtifact($artifactId)->pending()->firstOrFail();

        $issue = new LinkIssue(
            $release->id,
            $release->manifest_hash->get(),
            hash('sha256', 'walked secret'),
            LinkLifetime::Week,
            0,
            (string) Str::uuid(),
        );

        $this->dispatch(new IssueArtifactLinkCommand($artifactId, $issue));
    }

    /**
     * Gives the design system a next version with other rules and another blue.
     */
    private function publishNewSystem(string $systemId, int $basedOn): void
    {
        $tokens = str_replace('#2f6cc9', '#1f5cb9', $this->systemFiles()['tokens.json']);

        $this->publish($this->viewer(), $systemId, $basedOn, [
            [
                'path' => 'README.md',
                'text' => "- Version {$basedOn} and one more.",
            ],
            [
                'path' => 'tokens.json',
                'text' => $tokens,
            ],
        ]);
    }

    /**
     * Runs the jobs that make the screens of what was published, which wait in the queue.
     */
    private function makeScreens(): void
    {
        foreach (Queue::pushed(MakeStillScreens::class) as $job) {
            $this->app->call([$job, 'handle']);
        }
    }
}
