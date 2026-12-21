<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatFileEditData;
use Domain\Chat\Http\Menus\ChangedFileMenu;
use Domain\Chat\Http\Requests\ChatRequest;
use Override;

/**
 * Reads the file edits panel of the chat the address names.
 *
 * @implements PageResolver<list<ChatFileEditData>>
 */
final readonly class ChatFileEditsDataResolver implements PageResolver
{
    public function __construct(private ChatRequest $request, private DriverRunStore $runs) {}

    /**
     * The files of the project the chat's agents changed, the newest last.
     *
     * @return list<ChatFileEditData>
     */
    #[Override]
    public function resolve(): array
    {
        $subject = $this->request->runSubject();

        $changes = array_reverse($this->runs->fileChangesOf($subject));
        $edits = array_values(ChatFileEditData::collect($changes));

        $inboxId = $this->request->recordId();

        return array_map(
            static fn (ChatFileEditData $edit): ChatFileEditData => $edit->withContextMenu(
                ChangedFileMenu::referenceTo($inboxId, $edit->key),
            ),
            $edits,
        );
    }
}
