<?php

declare(strict_types=1);

namespace Tests\Artifacts;

use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use App\Http\Data\DialogReferenceData;
use App\Http\Dialogs\ShareRecordDialog;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Artifact::class)]
final class ArtifactSharingTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;
    use SeedsInbox;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('uploads');
    }

    public function test_one_with_a_file_of_a_chat_is_shared_by_a_person_only_and_a_reader_never_shares_it(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $other = $this->agentActor();
        $reader = $this->agentActor();
        $inbox = $this->openInbox('Data', [$agent]);
        $id = $this->artifactOf($agent)->id;
        $record = "artifact:{$id}";
        $data = CreateUploadData::new(UploadedFile::fake()->createWithContent('orders.csv', 'day,orders'));
        $upload = $this->asActor($agent, fn () => $this->dispatch(new CreateUploadCommand($inbox->id, $data)));

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            ['path' => 'screens/home.html', 'text' => '<h1>Home</h1>'],
            ['path' => 'data/orders.csv', 'upload' => $upload->id],
        ]);

        try {
            $this->asActor($agent, fn () => $this->dispatch(
                new ShareRecordCommand($record, Audience::ofActor($other->actorId())),
            ));

            $this->fail('The share was not refused.');
        } catch (ArtifactRefused $refused) {
            $this->assertStringContainsString($user->name(), $refused->getMessage());
        }

        $this->dispatch(new ShareRecordCommand($record, Audience::ofActor($reader->actorId())));

        $this->expectException(ShareRefused::class);

        try {
            $this->asActor($reader, fn () => $this->dispatch(
                new ShareRecordCommand($record, Audience::ofActor($other->actorId())),
            ));
        } finally {
            $this->assertSame(1, RecordShare::query()->count());
        }
    }

    public function test_a_shared_one_takes_no_file_of_a_chat_and_its_share_dialog_says_when_one_is_inside(): void
    {
        $this->actor();
        $agent = $this->agentActor();
        $reader = $this->newActor();
        $inbox = $this->openInbox('Data', [$agent]);
        $id = $this->artifactOf($agent)->id;
        $record = "artifact:{$id}";
        $data = CreateUploadData::new(UploadedFile::fake()->createWithContent('orders.csv', 'day,orders'));
        $upload = $this->asActor($agent, fn () => $this->dispatch(new CreateUploadCommand($inbox->id, $data)));
        $files = [
            $this->index('home'),
            ['path' => 'screens/home.html', 'text' => '<h1>Home</h1>'],
        ];
        $withFile = [...$files, ['path' => 'data/orders.csv', 'upload' => $upload->id]];

        $this->publish($agent, $id, 0, $withFile);

        $this->assertDialog(
            route('artifacts.show', $id, false),
            DialogReferenceData::forRecord(ShareRecordDialog::class, $record),
            fn (AssertableInertia $page) => $page->where('dialog.note', __('artifacts.share.holds_chat_file')),
        );

        $this->dispatch(new ShareRecordCommand($record, Audience::ofActor($reader->actorId())));

        $this->expectException(ArtifactRefused::class);

        try {
            $this->publish($agent, $id, 1, [['path' => 'data/more.csv', 'upload' => $upload->id]]);
        } finally {
            $this->assertSame(1, Artifact::query()->findOrFail($id)->version);
            $unused = ArtifactFile::query()->whereNull('version_id')->where('type', '!=', 'finished');

            $this->assertSame(0, $unused->count());
        }
    }

    public function test_its_share_dialog_has_a_part_for_anyone_with_the_link(): void
    {
        $this->actingOwner();
        config(['app.url' => 'https://journal.example.com']);
        $agent = $this->agentActor();
        $id = $this->artifactOf($agent)->id;

        $this->assertDialog(
            route('artifacts.show', $id, false),
            DialogReferenceData::forRecord(ShareRecordDialog::class, "artifact:{$id}"),
            fn (AssertableInertia $page) => $page
                ->where('dialog.section.component.path', 'components/share/PublicLinkSection')
                ->where('dialog.section.content.address', 'https://journal.example.com'),
        );
    }
}
