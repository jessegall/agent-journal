<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Commands\ReceiveExchange;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\SyncRemoteMembers\SyncRemoteMembersCommand;
use Domain\JournalLinks\Data\Contract\ChangeData;
use Domain\JournalLinks\Data\Contract\ExchangeData;
use Domain\JournalLinks\Dto\IncomingMessage;
use Domain\JournalLinks\Dto\JournalReport;
use Domain\JournalLinks\Dto\LinkFile;
use Domain\JournalLinks\Enums\LinkChangeType;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\LinkedMessage;
use Domain\JournalLinks\Models\RemoteMember;
use Domain\JournalLinks\Support\ChangeTypeFilter;
use Domain\JournalLinks\Support\ExchangeWriter;
use Domain\JournalLinks\Support\FileNameText;
use Domain\JournalLinks\Support\IncomingMarkWriter;
use Domain\JournalLinks\Support\LinkFileStore;
use Psr\Log\LoggerInterface;

#[Handles(ReceiveExchangeCommand::class)]
final readonly class ReceiveExchangeHandler extends CommandHandler
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private ExchangeWriter $writer,
        private IncomingMarkWriter $marks,
        private LinkFileStore $held,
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

        $report = new JournalReport($data->journal->safeName(), ChangeTypeFilter::of($data->knows), $received);

        $link->recordContact($report);

        $link->acknowledge($data->received);

        $this->commands->dispatch(new SyncRemoteMembersCommand($link->id, $data->remoteMembers()));

        foreach ($new as $change) {
            $this->apply($link, $change);
        }

        return $this->writer->of($link);
    }

    /**
     * Does here what changed there.
     */
    private function apply(JournalLink $link, ChangeData $change): void
    {
        match (LinkChangeType::tryFrom($change->type)) {
            LinkChangeType::Written => $this->write($link, $change),
            LinkChangeType::Deleted => $this->delete($link, $change),
            LinkChangeType::ReactionAdded => $this->marks->addReaction($link, $change),
            LinkChangeType::ReactionRemoved => $this->marks->removeReaction($link, $change),
            LinkChangeType::Read => $this->marks->read($link, $change),
            LinkChangeType::Ended => $this->commands->dispatch(new EndJournalLinkCommand($link->id)),
            default => null,
        };
    }

    /**
     * Writes the message as its writer, or gives it its new words.
     */
    private function write(JournalLink $link, ChangeData $change): void
    {
        foreach (IncomingMessage::of($change) as $message) {
            $writers = $link->memberWithRemoteId($message->writerId)->filter($this->isInChat($link, ?));

            foreach ($writers as $writer) {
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
     * Whether the member is still in the chat, as somebody here can take one out.
     */
    private function isInChat(JournalLink $link, RemoteMember $member): bool
    {
        return $this->inboxes->exists(InboxFilters::forActor($member)->only($link->inbox_id->get()));
    }

    /**
     * Sends the message in the chat, once for each version of its words, with its files. One that did not cross is
     * named in the text.
     */
    private function send(JournalLink $link, IncomingMessage $message): MessageHeader
    {
        $repliesTo = $message->repliesTo
            ->flatMap($link->messageWithSharedId(...))
            ->map(static fn (LinkedMessage $original): string => $original->message_id)
            // One that was deleted here meanwhile is answered by nothing any more.
            ->filter(fn (string $originalId): bool => $this->inboxes->findMessageById($originalId)->isDefined());

        $key = hash('sha256', "{$link->id}:{$message->sharedId}");

        $lost = array_filter(
            $message->files,
            fn (LinkFile $file): bool => ! $this->held->has($link->id, $file->id),
        );

        $body = FileNameText::under($message->body, array_column($lost, 'name'));
        $copy = MessageCopy::keyed($key, $message->revision, $message->needsReply);

        $sent = $this->inboxes->send(
            $link->inbox_id->get(),
            $body,
            $repliesTo,
            new None(),
            new Some($copy),
            $this->held->allOf($link->id, $message->files),
        );

        $link->linkRemote($sent->id, $message->sharedId, $message->revision);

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

        $message = $link->remoteMessage($change->message)->flatMap(
            fn (LinkedMessage $linked): Option => $this->inboxes->findMessageById($linked->message_id),
        );

        foreach ($message as $gone) {
            $this->current->actingAs(
                $gone->actorId,
                fn () => $this->inboxes->deleteMessage($gone->inboxId, $gone->id),
            );
        }
    }
}
