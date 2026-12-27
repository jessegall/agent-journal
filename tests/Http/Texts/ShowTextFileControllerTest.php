<?php

declare(strict_types=1);

namespace Tests\Http\Texts;

use App\Engine\Texts\TextFileDisk;
use App\Http\Controllers\Texts\ShowTextFileController;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowTextFileController::class)]
final class ShowTextFileControllerTest extends EngineTestCase
{
    use SeedsDocuments;

    /**
     * A picture of one point.
     */
    private const string PICTURE = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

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
