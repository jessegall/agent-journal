<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Enums\FilePreviewType;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Support\Number;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A file given with a chat message: its name, how big it is and where to download it.
 */
#[TypeScript]
final class ChatAttachmentData extends JournalData implements Contextual
{
    /**
     * The file's menu.
     *
     * @var Option<MenuReferenceData>
     */
    #[Computed]
    public Option $contextMenu {
        get => new Some(MenuReferenceData::to(FileMenu::class, $this->id));
    }

    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $name,
        public readonly string $size,
        public readonly string $href,
        public readonly bool $isImage,
    ) {}

    /**
     * The attachment an upload shows as.
     */
    public static function fromUpload(UploadResource $upload): self
    {
        $size = Number::fileSize($upload->size);
        $href = route('chats.uploads.show', [$upload->inboxId, $upload->id]);

        $isImage = FilePreviewType::isImage($upload->mimeType);

        return new self($upload->id, $upload->name, $size, $href, $isImage);
    }
}
