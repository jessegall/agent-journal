<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use App\Http\Menus\Contracts\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\MenuRequest;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Enums\FilePreviewType;
use Domain\Chat\Http\Menus\FileMenu;
use Domain\Chat\Http\Requests\UploadRequest;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Number;
use Override;

/**
 * The file the address names as its preview's header shows it: its kind and name, its size, who uploaded it, where it
 * is used, and the same actions as its menu.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class FileReaderDataResolver implements PageResolver, PlacedResolver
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
        $reference = MenuReferenceData::to(FileMenu::class, $upload->id);

        return RecordReaderData::titled($upload->name)
            ->withIcon(Icon::File)
            ->withMeta(FilePreviewType::labelOf($upload))
            ->withField(__('chat.files.reader.size'), Number::fileSize($upload->size))
            ->withField(__('chat.files.reader.uploaded_by'), $this->names->nameOrGone($upload->actorId))
            ->withTimeField(__('chat.files.reader.uploaded'), $upload->createdAt->toImmutable())
            ->withField(__('chat.files.reader.used_in'), $this->locationOf($upload))
            ->withContextMenu($reference, $this->menuOf($upload));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Inbox::class, $this->request->record()->inboxId);
    }

    /**
     * Where the file is used: the shared folder, or the chat it was given in.
     */
    private function locationOf(UploadContract $upload): string
    {
        if ($upload->isShared()) {
            return __('chat.files.reader.shared_folder');
        }

        $inbox = $this->inboxes->findOrFailById($upload->inboxId);

        return self::labelOf($inbox);
    }

    /**
     * The name of the chat the file was sent in.
     */
    private static function labelOf(InboxContract $inbox): string
    {
        return $inbox->label;
    }

    /**
     * The file's menu with what the enabled domains add to it.
     */
    private function menuOf(UploadContract $upload): MenuData
    {
        $request = MenuRequest::of(FileMenu::KEY, $upload->id, $this->current->actor());

        return $this->menus->withExtensions(FileMenu::menuOf($upload), $request);
    }
}
