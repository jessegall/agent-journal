<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\FilePreviewType;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\MenuRequest;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Chat\Http\Requests\UploadRequest;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Support\Number;
use Override;

/**
 * The file the address names as its preview's header shows it: its name, its size, who uploaded it, where it is used,
 * and the same actions as its menu.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class FileReaderDataResolver implements PageResolver
{
    public function __construct(
        private UploadRequest $request,
        private InboxesApi $inboxes,
        private ActorNameReader $names,
        private ContextMenuRegistry $menus,
        private CurrentActor $current,
    ) {}

    /**
     * The file's header with its facts and its menu.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $upload = $this->request->record();
        $mark = FileMenu::markOf($upload->id);

        return RecordReaderData::titled($upload->name)
            ->withField(__('chat.files.reader.size'), self::sizeOf($upload))
            ->withField(__('chat.files.reader.uploaded_by'), $this->uploaderOf($upload))
            ->withField(__('chat.files.reader.used_in'), $this->locationOf($upload))
            ->withContextMenu($mark, $this->menuOf($upload));
    }

    /**
     * What the file is and how large, such as PNG image · 312 KB.
     */
    private static function sizeOf(Upload $upload): string
    {
        $typeLabel = FilePreviewType::labelOf($upload);
        $size = Number::fileSize($upload->size);

        return __('chat.files.reader.size_value', ['type' => $typeLabel, 'size' => $size]);
    }

    /**
     * Who uploaded the file and when.
     */
    private function uploaderOf(Upload $upload): string
    {
        $name = $this->names->nameOf($upload->actor_id);
        $time = $upload->created_at->isoFormat(__('chat.files.reader.uploaded_at_format'));

        return __('chat.files.reader.uploaded_by_value', ['name' => $name, 'time' => $time]);
    }

    /**
     * Where the file is used: the shared folder, or the chat it was given in.
     */
    private function locationOf(Upload $upload): string
    {
        if ($upload->isShared()) {
            return __('chat.files.reader.shared_folder');
        }

        return $this->inboxes->findOrFail($upload->inbox_id)->label;
    }

    /**
     * The file's menu with what the enabled domains add to it.
     */
    private function menuOf(Upload $upload): MenuData
    {
        $request = MenuRequest::of(FileMenu::KEY, $upload->id, $this->current->actor());

        return $this->menus->withExtensions(FileMenu::menuOf($upload), $request);
    }
}
