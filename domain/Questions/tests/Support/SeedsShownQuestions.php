<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Support;

use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Resources\UploadResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Seeds pictures in a chat of the signed-in actor and questions that show them.
 */
trait SeedsShownQuestions
{
    use SeedsInbox;

    private function picture(string $name = 'logo.png'): UploadResource
    {
        Storage::fake('uploads');

        $chat = $this->openInbox('Design', [$this->actor()]);

        return $this->pictureIn($chat->id, $name);
    }

    private function pictureIn(string $inboxId, string $name = 'logo.png'): UploadResource
    {
        // Only the header is read for the size, so these bytes need no graphics library.
        $header = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NNCCCCC', 40, 20, 8, 2, 0, 0, 0).pack('N', 0);
        $data = CreateUploadData::new(UploadedFile::fake()->createWithContent($name, $header));

        return $this->dispatch(new CreateUploadCommand($inboxId, $data));
    }

    private function shownQuestion(UploadResource $upload): QuestionResource
    {
        $data = CreateQuestionData::new(
            title: 'This logo?',
            context: 'Made for the header.',
            shows: [[
                'record' => "upload:{$upload->id}",
                'name' => 'Logo',
            ]],
        );

        return $this->dispatch(new CreateQuestionCommand($data));
    }
}
