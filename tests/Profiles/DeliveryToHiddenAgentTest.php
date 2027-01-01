<?php

declare(strict_types=1);

namespace Tests\Profiles;

use App\Engine\Options\Some;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Publishing\AgentFileGatherer;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\UpdateAgentPublication\UpdateAgentPublicationCommand;
use App\Engine\Publishing\Contracts\FilePublisher;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\UpdateAgentPublicationData;
use App\Engine\Publishing\Dto\AgentFile;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Dto\PublicationRequest;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Http\Data\DialogReferenceData;
use App\Http\Publishing\PublicationReviewDialog;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(PublicationReviewDialog::class)]
final class DeliveryToHiddenAgentTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAddressRequests;
    use SeedsToolkitImages;

    public function test_an_agent_of_a_hidden_profile_is_counted_apart_and_a_failed_delivery_can_be_tried_again(): void
    {
        $this->actor();

        $actorId = $this->behindActor();

        $this->hiddenProfile('checker', agentActorId: new Some($actorId));

        $this->dispatch(
            new UpdateAgentPublicationCommand($actorId, UpdateAgentPublicationData::new(0, 'The disk is full.')),
        );

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingAction.label', self::publishLabelFor(__('core.publishing.review.journal_agents'))));

        $this->assertDialog('/skills', DialogReferenceData::to(
            PublicationReviewDialog::class,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.agents.0.note', __('core.publishing.review.internal'))
            ->where('dialog.agents.0.failure', 'The disk is full.')
            ->where('dialog.agents.0.retry.label', __('core.frontend.words.try_again')));
    }

    public function test_the_review_reads_one_version_for_its_added_changed_and_removed_files(): void
    {
        $this->actor();
        $skill = CreateSkillData::new(name: 'Checklist', description: 'Check the review.', body: 'Check the diffs.');
        $this->dispatch(new CreateSkillCommand($skill));

        $agent = $this->agentActor();
        $id = $agent->actorId();
        $root = sys_get_temp_dir().'/publication-review-'.Str::random(8);
        config(['journal.publishing.root' => $root]);
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($root));

        $request = PublicationRequest::of($agent);
        $current = $this->domain(AgentFileGatherer::class)->filesFor($request);
        $changed = $current[0]->destination();
        $added = $current[1]->destination();
        $removed = PublicationPath::of(PublicationRoot::DriverHome, 'retired-review-file.txt');
        $old = [
            AgentFile::of($changed, 'Earlier contents', PublicationMode::ByHand),
            AgentFile::of($removed, 'Retired contents', PublicationMode::ByHand),
        ];
        $data = CreatePublicationVersionData::new($old);
        $this->domain(FilePublisher::class)->write($id, $data->digest(), $old);
        $this->dispatch(new RecordActorPresenceCommand($id));
        $this->dispatch(new CreatePublicationVersionCommand($id, 0, $data));
        $this->dispatch(new ComparePublicationCommand($id, 'changed'));

        $read = function () use ($changed, $added): void {
            $reference = DialogReferenceData::to(PublicationReviewDialog::class);
            $dialog = $this->assertDialog('/skills', $reference, fn (AssertableInertia $page) => $page
                ->has('dialog.agents', 1));
            $files = collect($dialog['agents'][0]['files'])->keyBy('path');

            $this->assertSame(__('core.publishing.review.added'), $files[$added->relative]['change']);
            $this->assertSame(__('core.publishing.review.changed'), $files[$changed->relative]['change']);
        };
        $versions = [];
        $countVersions = function () use ($read, &$versions): void {
            $versions = $this->queriesOn('publication_versions', $read);
        };
        $publications = $this->queriesOn('agent_publications', $countVersions);

        $this->assertCount(1, $versions, implode("\n", $versions));
        $this->assertCount(2, $publications, implode("\n", $publications));
        $this->assertCount(1, array_unique($publications));
        $this->assertStringContainsString('- Earlier contents', $this->openedLines($id, $changed));
        $this->assertSame('- Retired contents', $this->openedLines($id, $removed));
    }

    /**
     * The changed lines of the file, as the review reads them when it is opened.
     */
    private function openedLines(string $actorId, PublicationPath $path): string
    {
        $dialog = $this->assertDialog(
            '/skills',
            DialogReferenceData::to(PublicationReviewDialog::class),
            static fn (AssertableInertia $opened) => $opened->has('dialog.openedFile'),
            values: [
                'reviewedActorId' => $actorId,
                'reviewedFile' => $path->key(),
            ],
            only: 'openedFile',
        );

        return $dialog['openedFile']['lines'];
    }

    /**
     * The id of an online actor that would get other files than it has in use.
     */
    private function behindActor(): string
    {
        $actorId = $this->agentActor()->actorId();
        $data = CreatePublicationVersionData::new([]);

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $data));
        $this->dispatch(new ComparePublicationCommand($actorId, 'changed'));

        return $actorId;
    }

    /**
     * The label of the button that publishes to them.
     */
    private static function publishLabelFor(string $who): string
    {
        return __('core.publishing.review.publish', ['who' => $who]);
    }
}
