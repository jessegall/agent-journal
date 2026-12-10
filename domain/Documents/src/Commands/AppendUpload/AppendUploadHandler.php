<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\AppendUpload;

use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\Support\ResolvesUploads;

/**
 * @deprecated
 */
final readonly class AppendUploadHandler extends DocumentCommandHandler
{
    use ResolvesUploads;

    public function handle(AppendUploadCommand $command): void
    {
        $index = $command->index;
        $text = $command->text;

        $upload = $this->unexpiredUpload($command->uploadId);
        $storedText = $upload->storedTextAt($index);

        if ($upload->hasReceivedChunk($index, $text, $command->digest, $storedText)) {
            return;
        }

        $upload->createTextUploadChunk($index, $text);
        $upload->countChunk(strlen($text));
    }
}
