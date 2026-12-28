<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Http;

use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Http\Controllers\FetchUploadController;
use Domain\Core\Inboxes\Support\UploadFetchLink;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FetchUploadController::class)]
final class FetchUploadControllerTest extends EngineTestCase
{
    use SeedsInbox;

    private string $uploadId;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');

        $file = UploadedFile::fake()->createWithContent('Archive.zip', 'PK');

        $this->inboxId = $this->openInbox('Team', [$this->actor()])->id;
        $this->uploadId = $this->dispatch(new CreateUploadCommand($this->inboxId, CreateUploadData::new($file)))->id;

        $this->withExceptionHandling();
    }

    public function test_the_signed_address_gives_the_file_without_a_sign_in_until_it_ends(): void
    {
        $address = $this->address();

        $this->signOut();

        $this->assertSame('PK', $this->get($address)->assertOk()->streamedContent());

        $this->travel(11)->minutes();

        $this->get($address)->assertForbidden();
    }

    public function test_an_address_that_was_not_signed_or_names_another_file_gives_nothing(): void
    {
        $this->get("/uploads/fetch/{$this->uploadId}")->assertForbidden();
        $this->get(str_replace($this->uploadId, 'another', $this->address()))->assertForbidden();
    }

    public function test_a_deleted_file_is_not_there(): void
    {
        $address = $this->address();

        $this->dispatch(new DeleteUploadCommand($this->inboxId, $this->uploadId));

        $this->get($address)->assertNotFound();
    }

    /**
     * The address of the file, signed for ten minutes.
     */
    private function address(): string
    {
        $end = now()->addMinutes(10);

        return URL::temporarySignedRoute(UploadFetchLink::ROUTE, $end, ['upload' => $this->uploadId], absolute: false);
    }
}
