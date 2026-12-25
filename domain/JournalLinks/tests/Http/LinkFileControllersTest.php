<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\RequestLog\Models\RequestLogEntry;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Core\Inboxes\UploadFilters;
use Domain\JournalLinks\Http\Controllers\GiveLinkFileController;
use Domain\JournalLinks\Http\Controllers\KeepLinkFileController;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkFileStore;
use Domain\JournalLinks\Support\LinkSecret;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Domain\JournalLinks\Tests\Support\SendsContractRequests;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(KeepLinkFileController::class)]
#[Tests(GiveLinkFileController::class)]
final class LinkFileControllersTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsJournalLinks;
    use SendsContractRequests;

    private const string ID = '01MAHFKM28G9R3SVPBA2RK6HR5';

    private Actor $user;

    private JournalLink $link;

    private string $key;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('uploads');
        Storage::fake(LinkFileStore::DISK);

        $this->key = LinkSecret::make();
        $this->user = $this->actor();
        $this->link = $this->hostLink($this->user, $this->key);

        $this->link->known_types = ['message.written', 'message.files'];

        $this->link->save();
    }

    public function test_a_file_waits_here_until_its_message_comes_and_is_cleared_after_a_day(): void
    {
        $this->give(UploadedFile::fake()->createWithContent('log.txt', 'line 1'))->assertNoContent();

        $held = $this->app->make(LinkFileStore::class);

        $this->assertSame('line 1', Storage::disk(LinkFileStore::DISK)->get("{$this->link->id}/".self::ID));
        $this->assertSame(0, RequestLogEntry::query()->count());

        $held->dropOld();

        $this->assertTrue($held->has($this->link->id, self::ID));

        $this->travel(25)->hours();

        $held->dropOld();

        $this->assertFalse($held->has($this->link->id, self::ID));
    }

    public function test_a_file_that_is_too_large_named_wrong_or_too_much_for_a_day_is_refused(): void
    {
        $file = UploadedFile::fake()->createWithContent('log.txt', 'line 1');

        $this->give(UploadedFile::fake()->create('film.mp4', 20_481))->assertUnprocessable();
        $this->give($file, '../../up')->assertUnprocessable();

        $this->app->make(RateLimiter::class)
            ->increment("journal-link:{$this->link->id}:file-bytes", 86_400, 1_073_741_824);

        $this->give($file)->assertStatus(413);

        $this->assertSame([], Storage::disk(LinkFileStore::DISK)->allFiles());
    }

    public function test_only_a_file_of_a_message_the_other_journal_does_not_have_yet_is_given(): void
    {
        $here = $this->link->inbox_id->get();
        $elsewhere = $this->openInbox('Work', $this->user)->id;

        $waiting = $this->write($here);
        $private = $this->write($elsewhere);

        $this->assertSame('line 1', $this->requestFile($waiting)->assertOk()->streamedContent());

        $this->requestFile($private)->assertNotFound();
        $this->requestFile($waiting, LinkSecret::make())->assertUnauthorized();

        $this->seedAsCommand(fn () => $this->link->refresh()->acknowledge($this->link->last_number));

        $this->requestFile($waiting)->assertNotFound();
    }

    /**
     * Writes a message with a file in the inbox, and gives the id of the file.
     */
    private function write(string $inboxId): string
    {
        $inboxes = $this->domain(InboxesApi::class);
        $file = UploadedFile::fake()->createWithContent('log.txt', 'line 1');

        $inboxes->send($inboxId, 'The log.', new None(), new None(), new None(), $file);

        return $inboxes->findUploads(UploadFilters::inInbox($inboxId))->first()->id;
    }

    /**
     * The answer to the other journal that gives a file.
     */
    private function give(UploadedFile $file, string $id = self::ID): TestResponse
    {
        $this->leave();

        return $this->withToken($this->key)
            ->post("/journal-links/{$this->link->id}/files", [
                'id' => $id,
                'file' => $file,
            ]);
    }

    /**
     * The answer to the other journal that requests a file.
     */
    private function requestFile(string $fileId, string $key = ''): TestResponse
    {
        $this->leave();

        return $this->withToken($key === '' ? $this->key : $key)
            ->get("/journal-links/{$this->link->id}/files/{$fileId}");
    }
}
