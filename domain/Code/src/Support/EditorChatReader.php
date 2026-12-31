<?php

declare(strict_types=1);

namespace Domain\Code\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Code\Commands\ChooseCodeChat\ChooseCodeChatCommand;
use Domain\Code\Commands\CommentOnCode\CommentOnCodeCommand;
use Domain\Code\Contracts\EditorChats;
use Domain\Code\Data\CodeChatData;
use Domain\Code\Data\CodeChatPlaceData;
use Domain\Code\Models\CodeChatChoice;

/**
 * Reads which chat goes with the editor of a project for the viewer.
 */
final readonly class EditorChatReader
{
    public function __construct(
        private CurrentActor $current,
        private Journal $journal,
        private SharedChatReader $shared,
    ) {}

    /**
     * The chat the editor was opened from, or else the one chosen for the project, never one shared with another
     * journal; none while there are no chats.
     *
     * @param  string  $projectId
     * @param  Option<string>  $fromInboxId  the chat the editor was opened from
     * @return Option<CodeChatPlaceData>
     */
    public function placeIn(string $projectId, Option $fromInboxId = new None()): Option
    {
        foreach ($this->journal->extensions()->implementing(EditorChats::class)->make() as $chats) {
            $sharedIds = $this->shared->ids();
            $isKept = static fn (string $inboxId): bool => ! in_array($inboxId, $sharedIds, true);

            $chosen = $fromInboxId
                ->filter($isKept)
                ->flatMap($chats->chatOf(...))
                ->orElse($this->chosenIn($projectId)->filter($isKept)->flatMap($chats->chatOf(...)));

            $chooseHref = ReaderActionAddress::of(
                ChooseCodeChatCommand::class,
                $projectId,
                ReaderActionAddress::QUIET,
            );

            $sendHref = ReaderActionAddress::of(
                CommentOnCodeCommand::class,
                $projectId,
                ReaderActionAddress::QUIET,
            );

            $newChatHref = $chats->newChatHref();

            return new Some(new CodeChatPlaceData($chosen, $chooseHref, $sendHref, $sharedIds, $newChatHref));
        }

        return new None();
    }

    /**
     * The id of the chat the viewer chose for the project.
     *
     * @param  string  $projectId
     * @return Option<string>
     */
    private function chosenIn(string $projectId): Option
    {
        $choice = CodeChatChoice::query()->forActor($this->current->actor())->inProject($projectId)->option();

        return $choice->map(static fn (CodeChatChoice $kept): string => $kept->inbox_id);
    }
}
