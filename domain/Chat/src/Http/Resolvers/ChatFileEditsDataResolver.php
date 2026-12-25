<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Chat\Data\ChatEditedFileData;
use Domain\Chat\Data\ChatFileEditDetailsData;
use Domain\Chat\Http\Menus\ChangedFileMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Support\ChatFileChanges;
use Override;

/**
 * Reads the file edits panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatEditedFileData>>
 */
final readonly class ChatFileEditsDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(private ChatRequest $request, private DriverRunStore $runs) {}

    /**
     * The files of the project the chat's agents changed, the newest first.
     *
     * @return list<ChatEditedFileData>
     */
    #[Override]
    public function resolve(): array
    {
        $inboxId = $this->request->recordId();

        return array_map(
            static fn (ChatEditedFileData $file): ChatEditedFileData => $file->withContextMenu(
                ChangedFileMenu::referenceTo($inboxId, $file->editKey),
            ),
            $this->changes()->rows(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return $this->request->place();
    }

    /**
     * The file edit details explicitly requested by the panel.
     *
     * @return list<ChatFileEditDetailsData>
     */
    public function details(): array
    {
        $keys = $this->request->fileEditKeys();

        if ($keys === []) {
            return [];
        }

        return $this->changes()->details($keys);
    }

    /**
     * The file edits belonging to the chat at this address.
     */
    private function changes(): ChatFileChanges
    {
        $subject = $this->request->runSubject();

        return new ChatFileChanges($this->runs->fileChangesOf(DriverRunFilters::bySubjects($subject)));
    }
}
