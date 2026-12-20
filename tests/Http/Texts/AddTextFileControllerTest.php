<?php

declare(strict_types=1);

namespace Tests\Http\Texts;

use App\Engine\Texts\TextFileDisk;
use App\Http\Controllers\Texts\AddTextFileController;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(AddTextFileController::class)]
final class AddTextFileControllerTest extends EngineTestCase
{
    use SeedsDocuments;

    /**
     * A picture of one point.
     */
    private const string PICTURE = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_a_picture_is_shown_and_a_file_is_saved_at_the_address_the_text_names(): void
    {
        $this->actor();

        Storage::fake(TextFileDisk::DISK);

        $address = $this->filesOf($this->document()->id);
        $picture = $this->post($address, ['file' => self::picture('The Plan ö.PNG')])->assertSuccessful()->json();
        $file = $this->post($address, ['file' => UploadedFile::fake()->createWithContent('page.html', '<script></script>')])->json();

        $this->assertTrue($picture['isImage']);
        $this->assertStringEndsWith('/the-plan-o.png', $picture['href']);

        $this->get($picture['href'])->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertFalse($file['isImage']);
        $this->get($file['href'])->assertDownload('page.html');
    }

    public function test_the_files_of_a_draft_open_for_its_writer_alone(): void
    {
        $this->actor();

        Storage::fake(TextFileDisk::DISK);

        $address = $this->filesOf($this->dispatch(new DraftDocumentCommand())->id);
        $href = $this->post($address, ['file' => self::picture('a.png')])->json('href');

        $this->get($href)->assertOk();
        $this->withExceptionHandling()->actingAs($this->newActor());
        $this->get($href)->assertNotFound();
        $this->post($address, ['file' => self::picture('b.png')])->assertNotFound();
    }

    public function test_the_files_go_with_their_text(): void
    {
        $this->actor();

        $disk = Storage::fake(TextFileDisk::DISK);
        $document = $this->document();

        $this->post($this->filesOf($document->id), ['file' => self::picture('a.png')]);
        $this->assertCount(1, $disk->allFiles());
        $this->dispatch(new DeleteDocumentCommand($document->id));
        $this->assertCount(0, $disk->allFiles());
    }

    /**
     * Where the files of the document are sent.
     */
    private function filesOf(string $documentId): string
    {
        return route('texts.files.add', ['document', $documentId]);
    }

    /**
     * A picture with the name.
     */
    private static function picture(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, (string) base64_decode(self::PICTURE, true));
    }
}
