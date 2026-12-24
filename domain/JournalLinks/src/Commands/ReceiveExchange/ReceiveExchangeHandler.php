<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ReceiveExchange;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Dto\HeardJournal;
use Domain\JournalLinks\Dto\IncomingMessage;
use Domain\JournalLinks\Dto\LinkFile;
use Domain\JournalLinks\Enums\LinkChangeKind;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\LinkedMessage;
use Domain\JournalLinks\Support\ExchangeWriter;
use Domain\JournalLinks\Support\FileNameText;
use Domain\JournalLinks\Support\HeldFiles;
use Domain\JournalLinks\Support\IncomingMarks;
use Domain\JournalLinks\Support\KnownKinds;
use Psr\Log\LoggerInterface;

#[Handles(ReceiveExchangeCommand::class)]
final readonly class ReceiveExchangeHandler extends CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private ExchangeWriter $writer,
        private IncomingMarks $marks,
        private HeldFiles $held,
        private LoggerInterface $log,
    ) {}

    /**
     * Keeps who takes part there now, forgets what it has of this journal and takes in what is new there. A change that
     * came before is left out, and one this journal cannot use is counted all the same, so it never holds up the rest.
     */
    public function handle(JournalLink $link, ExchangeData $data): ExchangeData
    {
        $new = $data->changesAfter($link->received_number);
        $received = max($link->received_number, $data->newestNumber());

        $link->hear(new HeardJournal($data->journal->safeName(), KnownKinds::of($data->knows), $received));
        $link->acknowledge($data->received);

        $this->commands->dispatch(new SyncRemoteMembersCommand($link->id, $data->remoteMembers()));

        foreach ($new as $change) {
            $this->take($link, $change);
        }

        return $this->writer->of($link);
    }

    /**
     * Does here what changed there.
     */
    private function take(JournalLink $link, ChangeData $change): void
    {
        match (LinkChangeKind::tryFrom($change->kind)) {
            LinkChangeKind::Written => $this->write($link, $change),
            LinkChangeKind::Deleted => $this->delete($link, $change),
            LinkChangeKind::ReactionAdded => $this->marks->addReaction($link, $change),
            LinkChangeKind::ReactionRemoved => $this->marks->removeReaction($link, $change),
            LinkChangeKind::Read => $this->marks->read($link, $change),
            LinkChangeKind::Ended => $this->commands->dispatch(new EndJournalLinkCommand($link->id)),
            default => null,
        };
    }

    /**
     * Writes the message as its writer, or gives it its new words.
     */
    private function write(JournalLink $link, ChangeData $change): void
    {
        foreach (IncomingMessage::of($change) as $message) {
            foreach ($link->members()->where('remote_id', $message->writerId)->option() as $writer) {
                $this->current->actingAs(
                    $writer->actor_id,
                    fn (): MessageHeader => $this->send($link, $message),
                );

                return;
            }
        }

        $this->log->warning('A change of another journal was skipped, as it is not valid.', [
            'link' => $link->id,
            'number' => $change->number,
        ]);
    }

    /**
     * Sends the message in the chat, once for each version of its words, with its files. One that did not cross is named in
     * the text.
     */
    private function send(JournalLink $link, IncomingMessage $message): MessageHeader
    {
        $repliesTo = $message->repliesTo
            ->flatMap(static fn (string $sharedId) => $link->linkedMessages()->withSharedId($sharedId)->option())
            ->map(static fn (LinkedMessage $answered): string => $answered->message_id);

        $key = hash('sha256', "{$link->id}:{$message->sharedId}");

        $lost = array_filter(
            $message->files,
            fn (LinkFile $file): bool => ! $this->held->has($link->id, $file->id),
        );

        $sent = $this->inboxes->send(
            $link->inbox_id->get(),
            FileNameText::under($message->body, array_column($lost, 'name')),
            $repliesTo,
            new None(),
            new Some(MessageCopy::keyed($key, $message->revision, $message->requestsAnswer)),
            $this->held->allOf($link->id, $message->files),
        );

        $link->linkTheirs($sent->id, $message->sharedId, $message->revision);

        return $sent;
    }

    /**
     * Deletes the message here too, when it was written there and still stands here.
     */
    private function delete(JournalLink $link, ChangeData $change): void
    {
        if (! is_string($change->message)) {
            return;
        }

        $theirs = $link->linkedMessages()->withSharedId($change->message)->where('is_ours', false)->option();

        $message = $theirs->flatMap(
            fn (LinkedMessage $linked) => $this->inboxes->findMessageById($linked->message_id),
        );

        foreach ($message as $gone) {
            $this->current->actingAs(
                $gone->actorId,
                fn () => $this->inboxes->deleteMessage($gone->inboxId, $gone->id),
            );
        }
    }
}
