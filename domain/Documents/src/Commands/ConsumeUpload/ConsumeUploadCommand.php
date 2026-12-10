<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\ConsumeUpload;

use App\Bus\Attributes\HandledBy;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Enums\UploadType;

/**
 * Uses up a sealed upload as the text it was made for; an upload not sealed for that use is refused. Only making a
 * document or a report and editing a document from an upload run it.
 *
 * @extends DocumentCommand<null>
 */
#[HandledBy(ConsumeUploadHandler::class)]
final readonly class ConsumeUploadCommand extends DocumentCommand
{
    public function __construct(public string $uploadId, public UploadType $type) {}
}
