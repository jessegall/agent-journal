<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Messages\Dtos\IncomingFile;
use Domain\Chat\Data\Attributes\Rules\FileList;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the composer sends: the body exactly as typed (never trimmed, see bootstrap/app.php), the chat inbox it is
 * posted in under its request key, the agent and session the sender saw run, so a message never reaches a session
 * the sender did not see, and the files attached to it.
 *
 * @deprecated
 */
#[TypeScript]
final class MessageInput extends Data
{
    /**
     * The most files one message carries.
     */
    public const int FILE_COUNT_LIMIT = 5;

    /**
     * The most kilobytes one file holds: PHP's own upload limit.
     */
    public const int FILE_KILOBYTE_LIMIT = 2048;

    /**
     * @param  list<UploadedFile>  $attachments
     */
    public function __construct(
        #[Regex('/\S/')]
        public readonly string $body,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string|null $agent = null,
        #[Ulid]
        public readonly string|null $expectedSessionId = null,
        public readonly int|null $targetMessageNumber = null,
        #[LiteralTypeScriptType('File[]')]
        #[Max(self::FILE_COUNT_LIMIT), FileList(self::FILE_KILOBYTE_LIMIT)]
        public readonly array $attachments = [],
        public readonly int|null $editorSaveVersion = null,
    ) {}

    /**
     * The attached files, as the message post keeps them.
     *
     * @return list<IncomingFile>
     */
    public function incomingFiles(): array
    {
        return array_map(IncomingFile::fromUploadedFile(...), $this->attachments);
    }
}
