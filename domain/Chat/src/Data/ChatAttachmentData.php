<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Number;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file given with a chat message: its name, how big it is and where to download it.
 */
#[TypeScript]
final class ChatAttachmentData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $size,
        public readonly string $href,
    ) {}

    /**
     * The attachment an upload shows as.
     */
    public static function fromUpload(Upload $upload): self
    {
        $size = Number::fileSize($upload->size);
        $href = route('chats.uploads.show', [$upload->inbox_id, $upload->id]);

        return new self($upload->id, $upload->name, $size, $href);
    }
}
