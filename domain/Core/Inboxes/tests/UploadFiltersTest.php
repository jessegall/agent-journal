<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Domains\Exceptions\InvalidSelection;
use App\Engine\Domains\Paginated;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Commands\ShareUpload\ShareUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Core\Inboxes\UploadFilters;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UploadFilters::class)]
final class UploadFiltersTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');
    }

    public function test_a_page_of_the_files_of_every_inbox_is_refused(): void
    {
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertThrows(
            fn () => $inboxes->findUploads(UploadFilters::all(), new Paginated(10)),
            InvalidSelection::class,
        );
    }

    public function test_a_member_finds_only_the_files_of_its_own_inboxes_with_their_total(): void
    {
        $stranger = $this->newActor();

        $this->asActor(
            $stranger,
            fn (): UploadContract => $this->uploadIn($this->inboxWith($stranger)->id, 'theirs.txt'),
        );

        $actor = $this->actor();
        $upload = $this->uploadIn($this->inboxWith($actor)->id, 'plan.txt');
        $files = $this->domain(InboxesApi::class)->findUploads(UploadFilters::forActor($actor), new Paginated(10));

        $actual = $files->getCollection()
            ->map(static fn (UploadContract $upload): string => $upload->id)
            ->values()
            ->all();

        $this->assertSame(
            [$upload->id],
            $actual,
        );

        $this->assertSame(1, $files->total());
    }

    public function test_the_words_of_a_name_are_searched_as_they_are_written(): void
    {
        $actor = $this->actor();
        $inboxId = $this->inboxWith($actor)->id;

        $this->uploadIn($inboxId, 'plan.txt');

        $named = $this->uploadIn($inboxId, '50%_plan.txt');

        $files = $this->domain(InboxesApi::class)->findUploads(
            UploadFilters::forActor($actor)->nameContains('%_'),
            new Paginated(10),
        );

        $actual = $files->getCollection()
            ->map(static fn (UploadContract $upload): string => $upload->id)
            ->values()
            ->all();

        $this->assertSame(
            [$named->id],
            $actual,
        );
    }

    public function test_a_file_asked_in_another_inbox_is_not_given(): void
    {
        $actor = $this->actor();
        $upload = $this->uploadIn($this->inboxWith($actor)->id, 'plan.txt');
        $inboxes = $this->domain(InboxesApi::class);

        $condition = Option::fromValue(
            $inboxes->findUploads(UploadFilters::inInbox($this->inboxWith($actor)->id)->only($upload->id))->first(),
        )->isEmpty();

        $this->assertTrue(
            $condition,
        );

        $this->assertTrue($inboxes->findUploadById($upload->id)->isDefined());
    }

    public function test_a_private_file_that_is_shared_stays_the_same_file_of_its_message(): void
    {
        $upload = $this->uploadIn($this->inboxWith($this->actor())->id, 'plan.txt');
        $inboxes = $this->domain(InboxesApi::class);

        $this->assertFalse($upload->isShared());

        $this->dispatch(new ShareUploadCommand($upload->inboxId, $upload->id));

        $this->assertTrue($inboxes->findUploadById($upload->id)->get()->isShared());
        $this->assertDatabaseCount('uploads', 1);
    }

    /**
     * A file sent in a message of the inbox.
     */
    private function uploadIn(string $inboxId, string $name): UploadContract
    {
        $inboxes = $this->domain(InboxesApi::class);
        $message = $inboxes->send($inboxId, 'Here', files: UploadedFile::fake()->create($name, 1));
        $filters = MessageFilters::inInbox($inboxId)->withQuoteAndFiles();

        return Option::fromValue($inboxes->findMessages($filters->only($message->id))->first())
            ->get()
            ->attachedUploads()
            ->firstOrFail();
    }
}
