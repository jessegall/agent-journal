<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use Domain\Chat\Contracts\ChatFolderSource;
use Domain\Chat\Data\ChatFolderData;
use Domain\Core\Agents\Dto\InLinkedFolder;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Terminals\Models\TerminalChat;
use Override;

/**
 * Offers the folders a viewer's own machines ran chats in: what those machines reported, never what a page sends.
 */
final readonly class TerminalChatFolders implements ChatFolderSource
{
    /**
     * The most chats read, those made last first.
     */
    private const int CHAT_LIMIT = 100;

    public function __construct(
        private CurrentActor $current,
        private ProjectsApi $projects,
        private MachinePresence $presence,
        private FolderPermissionReader $permissions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function folders(): array
    {
        $chats = TerminalChat::query()
            ->forOwner($this->current->actor()->actorId())
            ->whereNotNull('machine_mark')
            ->whereNotNull('linked_folder')
            ->inLinkedFolder()
            ->latest('id')
            ->limit(self::CHAT_LIMIT)
            ->get()
            ->unique->placeKey();

        $projectIds = $chats->pluck('project_id')->unique()->values()->all();
        $filters = ProjectFilters::all()->withFolderLinks()->only($projectIds);
        $projects = $this->projects->findMany($filters)->keyBy('id');

        $skipping = $this->permissions->skippingOf($this->current->actor()->actorId());

        return $chats
            ->filter(static fn (TerminalChat $chat): bool => $projects->has($chat->project_id)
                && $projects[$chat->project_id]->isLinkedTo(
                    $chat->linked_folder->get(),
                    $chat->owner_id,
                    $chat->machine_name,
                    $chat->machine_mark,
                ))
            ->map(fn (TerminalChat $chat): ChatFolderData => $this->folderOf(
                $chat,
                $projects[$chat->project_id],
                $skipping->only($chat->placeKey())->collapse()->values()->all(),
            ))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function placeOf(string $id): Option
    {
        return TerminalChat::query()
            ->whereKey($id)
            ->forOwner($this->current->actor()->actorId())
            ->whereNotNull('machine_mark')
            ->whereNotNull('linked_folder')
            ->option()
            ->filter($this->isStillLinked(...))
            ->map(static fn (TerminalChat $chat): InLinkedFolder => new InLinkedFolder(
                $chat->project_id,
                $chat->machine_mark->get(),
                $chat->linked_folder->get(),
            ));
    }

    /**
     * Whether a link holds the folder of the chat now.
     */
    private function isStillLinked(TerminalChat $chat): bool
    {
        return $this->projects->findFirst(ProjectFilters::all()->withFolderLinks()->only($chat->project_id))
            ->filter(static fn (ProjectContract $project): bool => $project->isLinkedTo(
                $chat->linked_folder->get(),
                $chat->owner_id,
                $chat->machine_name,
                $chat->machine_mark,
            ))
            ->isDefined();
    }

    /**
     * The folder the chat ran in, as the page shows it.
     *
     * @param  TerminalChat  $chat
     * @param  ProjectContract  $project
     * @param  list<string>  $skipping  the programs that skip permission questions there
     * @return ChatFolderData
     */
    private function folderOf(TerminalChat $chat, ProjectContract $project, array $skipping): ChatFolderData
    {
        $folder = $chat->linked_folder->get();

        return ChatFolderData::from([
            'id' => $chat->id,
            'project' => $project->id,
            'name' => $project->name,
            'path' => $folder,
            'argument' => escapeshellarg($folder),
            'machine' => $chat->machine_name,
            'machineKey' => hash('xxh128', $chat->machine_mark->get()),
            'isOnline' => $this->presence->isHere($chat->machine_mark->get()),
            'skipsPermissionsWith' => $skipping,
        ]);
    }
}
