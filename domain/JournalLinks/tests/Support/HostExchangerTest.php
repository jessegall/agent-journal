<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Closure;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Contracts\MessageReactionContract;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Commands\EndJournalLink\EndJournalLinkCommand;
use Domain\JournalLinks\Commands\LeaveJournalLink\LeaveJournalLinkCommand;
use Domain\JournalLinks\Data\JoinJournalData;
use Domain\JournalLinks\Enums\JournalLinkRole;
use Domain\JournalLinks\Enums\JournalLinkStatus;
use Domain\JournalLinks\Jobs\QuietLinkSweeper;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\LinkChange;
use Domain\JournalLinks\Support\HostExchanger;
use Domain\JournalLinks\Support\JournalJoiner;
use Domain\JournalLinks\Support\LinkFileStore;
use Domain\JournalLinks\Support\LinkSecret;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HostExchanger::class)]
final class HostExchangerTest extends EngineTestCase
{
    use JournalPair;
    use SeedsJournalLinks;

    private JournalLink $guest;

    private JournalLink $host;

    public function test_a_message_of_either_side_stands_once_in_the_chat_of_the_other(): void
    {
        $this->connect();

        $this->write($this->guest, 'Does the new route work?');
        $this->write($this->host, 'It does.');

        $this->exchange();
        $this->exchange();

        $this->assertSame(['Does the new route work?', 'It does.'], $this->bodiesIn($this->host));
        $this->assertSame(['Does the new route work?', 'It does.'], $this->bodiesIn($this->guest));
        $this->assertSame(0, LinkChange::queryUnder(JournalLink::query())->count());
    }

    public function test_an_edit_and_an_answer_cross_and_a_deleted_message_goes_on_both_sides(): void
    {
        $this->connect();

        $inboxes = $this->domain(InboxesApi::class);
        $question = $this->write($this->guest, 'Which feilds?');

        $change = UpdateMessageData::new('Which fields?');

        $this->dispatch(new UpdateMessageCommand($this->guest->inbox_id->get(), $question, $change));

        $shown = $this->messagesIn($this->host)[0];

        $this->assertSame('Which fields?', $shown->body);

        $this->as($this->host, fn () => $inboxes->send($shown->inboxId, 'Two.', new Some($shown->id)));
        $this->exchange();

        $this->assertSame($question, $this->messagesIn($this->guest)[1]->repliesToMessageId->get());

        $inboxes->deleteMessage($this->guest->inbox_id->get(), $question);

        $this->assertSame(['Two.'], $this->bodiesIn($this->host));
    }

    public function test_what_was_written_while_the_line_was_broken_arrives_once_and_in_order(): void
    {
        $this->connect();

        $this->broken = 10;

        $bodies = array_map(static fn (int $number): string => "Message {$number}", range(1, 25));

        foreach ($bodies as $number => $body) {
            $this->write($this->guest, $body);

            if ($number === 5) {
                $this->assertTrue($this->guest->refresh()->state->is(JournalLinkStatus::Away));
            }
        }

        $this->lost = 1;

        $this->exchange();
        $this->exchange();

        $this->assertSame($bodies, $this->bodiesIn($this->host));
        $this->assertTrue($this->guest->refresh()->state->is(JournalLinkStatus::Active));
    }

    public function test_ids_of_records_and_keys_stay_here(): void
    {
        $this->connect();

        $id = '01mahfkm28g9r3svpba2rk6hr3';

        $this->write($this->guest, "Look at task:{$id} with [[secret:{$id}]].");

        $this->assertSame(['Look at task with [key].'], $this->bodiesIn($this->host));
    }

    public function test_a_host_that_closed_the_link_ends_it_here_and_a_quiet_guest_counts_as_away(): void
    {
        $this->connect();

        $this->travel(2)->minutes();

        dispatch_sync(new QuietLinkSweeper());

        $this->assertTrue($this->host->refresh()->state->is(JournalLinkStatus::Away));

        $this->dispatch(new EndJournalLinkCommand($this->host->id));

        $this->exchange();

        $this->assertTrue($this->guest->refresh()->state->is(JournalLinkStatus::Ended));
        $this->assertTrue($this->guest->key_reference->isEmpty());

        $this->write($this->guest, 'Only here.');

        $this->assertSame([], $this->bodiesIn($this->host));
    }

    public function test_a_guest_that_leaves_notifies_its_host_also_when_that_was_away(): void
    {
        $this->connect();

        $this->write($this->guest, 'Goodbye.');

        $this->broken = 1;

        $this->leave($this->guest);

        $this->assertTrue($this->guest->refresh()->state->is(JournalLinkStatus::Ended));
        $this->assertTrue($this->guest->key_reference->isDefined());

        $this->exchange();

        $this->assertTrue($this->guest->refresh()->key_reference->isEmpty());
        $this->assertTrue($this->host->refresh()->state->is(JournalLinkStatus::Ended));

        $this->write($this->host, 'Only here.');

        $this->assertSame(['Goodbye.'], $this->bodiesIn($this->guest));
    }

    public function test_the_next_request_shows_that_a_host_left(): void
    {
        $this->connect();

        $this->leave($this->host);
        $this->exchange();

        $this->assertTrue($this->guest->refresh()->state->is(JournalLinkStatus::Ended));
        $this->assertTrue($this->guest->key_reference->isEmpty());
    }

    public function test_a_deleted_chat_is_left_and_a_host_that_never_answers_is_told_for_a_day(): void
    {
        $this->connect();

        $this->broken = 100;

        $this->as($this->guest, fn () => $this->dispatch(new DeleteInboxCommand($this->guest->inbox_id->get())));

        dispatch_sync(new QuietLinkSweeper());

        $this->assertTrue($this->guest->refresh()->state->is(JournalLinkStatus::Ended));
        $this->assertTrue($this->guest->key_reference->isDefined());

        $this->travel(25)->hours();
        $this->exchange();

        $this->assertTrue($this->guest->refresh()->key_reference->isEmpty());
    }

    public function test_only_who_the_chat_is_for_leaves_it(): void
    {
        $this->withExceptionHandling();
        $this->connect();

        $this->actor();
        $this->post(ReaderActionAddress::of(LeaveJournalLinkCommand::class, $this->guest->id))->assertNotFound();

        $this->assertTrue($this->guest->refresh()->state->is(JournalLinkStatus::Active));
    }

    public function test_a_reaction_crosses_once_and_is_taken_back_on_both_sides(): void
    {
        $this->connect();

        $inboxes = $this->domain(InboxesApi::class);
        $question = $this->write($this->guest, 'Does the new route work?');
        $shown = $this->messagesIn($this->host)[0];

        $this->as($this->host, static fn () => $inboxes->addReaction($shown->inboxId, $shown->id, Reaction::Done));

        $this->lost = 1;

        $this->exchange();
        $this->exchange();

        $this->assertSame([Reaction::Done], $this->reactionsIn($this->guest));

        $this->as($this->host, static fn () => $inboxes->removeReaction($shown->inboxId, $shown->id, Reaction::Done));

        $this->as($this->guest, fn () => $inboxes->addReaction(
            $this->guest->inbox_id->get(),
            $question,
            Reaction::Eyes,
        ));

        $this->exchange();

        $this->assertSame([Reaction::Eyes], $this->reactionsIn($this->guest));
        $this->assertSame([Reaction::Eyes], $this->reactionsIn($this->host));
        $this->assertSame(0, LinkChange::queryUnder(JournalLink::query())->count());
    }

    public function test_a_reaction_given_taken_back_and_given_again_while_the_line_was_broken_stands(): void
    {
        $this->connect();

        $inboxes = $this->domain(InboxesApi::class);
        $question = $this->write($this->guest, 'Does the new route work?');
        $inboxId = $this->guest->inbox_id->get();

        $this->broken = 3;

        $this->as($this->guest, static function () use ($inboxes, $inboxId, $question): void {
            $inboxes->addReaction($inboxId, $question, Reaction::Party);
            $inboxes->removeReaction($inboxId, $question, Reaction::Party);
            $inboxes->addReaction($inboxId, $question, Reaction::Party);
        });

        $this->exchange();

        $this->assertSame([Reaction::Party], $this->reactionsIn($this->host));
    }

    public function test_a_journal_without_reactions_is_sent_none(): void
    {
        $this->connect();

        $this->write($this->guest, 'Does the new route work?');

        $this->host->refresh();

        $this->host->known_types = ['message.written', 'message.deleted', 'link.ended'];

        $this->host->save();

        $shown = $this->messagesIn($this->host)[0];

        $this->as($this->host, fn () => $this->domain(InboxesApi::class)
            ->addReaction($shown->inboxId, $shown->id, Reaction::Done));

        $this->assertSame(0, LinkChange::queryUnder(JournalLink::query())->count());
    }

    public function test_a_message_counts_as_read_once_somebody_there_read_it_until_its_words_change(): void
    {
        $this->connect();

        $question = $this->write($this->guest, 'Which feilds?');

        $this->assertTrue($this->awaitsOthers($this->guest));

        $this->readIn($this->host);
        $this->exchange();

        $this->assertFalse($this->awaitsOthers($this->guest));

        $change = new UpdateMessageCommand(
            $this->guest->inbox_id->get(),
            $question,
            UpdateMessageData::new('Which fields?'),
        );

        $this->as($this->guest, fn () => $this->dispatch($change));

        $this->exchange();

        $this->assertTrue($this->awaitsOthers($this->guest));

        $this->readIn($this->host);
        $this->exchange();

        $this->assertFalse($this->awaitsOthers($this->guest));
    }

    public function test_a_file_of_either_side_stands_under_its_message_on_the_other(): void
    {
        $this->connect();

        $this->write($this->guest, 'The log.', UploadedFile::fake()->createWithContent('log.txt', 'line 1'));
        $this->write($this->host, '', UploadedFile::fake()->createWithContent('answer.txt', 'line 2'));

        $this->exchange();
        $this->exchange();

        $this->assertSame(['The log.', ''], $this->bodiesIn($this->host));
        $this->assertSame(['The log.', ''], $this->bodiesIn($this->guest));

        $this->assertSame([
            'log.txt' => 'line 1',
            'answer.txt' => 'line 2',
        ], $this->filesIn($this->host));

        $this->assertSame([
            'log.txt' => 'line 1',
            'answer.txt' => 'line 2',
        ], $this->filesIn($this->guest));

        $this->assertSame([], Storage::disk(LinkFileStore::DISK)->allFiles());
    }

    public function test_a_file_waits_with_its_message_for_a_broken_line(): void
    {
        $this->connect();

        $this->broken = 8;

        $this->write($this->guest, 'The log.', UploadedFile::fake()->createWithContent('log.txt', 'line 1'));

        for ($count = 0; $count < 5; $count++) {
            $this->exchange();
        }

        $this->assertSame(['The log.'], $this->bodiesIn($this->host));
        $this->assertSame(['log.txt' => 'line 1'], $this->filesIn($this->host));
    }

    public function test_a_file_that_never_comes_through_is_named_and_holds_nothing_up(): void
    {
        $this->connect();

        $this->brokenFiles = 100;

        $this->write($this->guest, 'The log.', UploadedFile::fake()->createWithContent('log.txt', 'line 1'));
        $this->write($this->guest, 'Got it?');

        for ($count = 0; $count < 4; $count++) {
            $this->exchange();
        }

        $this->assertSame(["The log.\n\nFile: log.txt", 'Got it?'], $this->bodiesIn($this->host));
        $this->assertSame([], $this->filesIn($this->host));
    }

    public function test_that_a_writer_needs_an_answer_crosses(): void
    {
        $this->connect();

        $this->as($this->guest, fn () => $this->domain(InboxesApi::class)->send(
            $this->guest->inbox_id->get(),
            'Which fields?',
            copy: new Some(new MessageCopy(requestsAnswer: true)),
        ));

        $this->assertTrue($this->messagesIn($this->host)[0]->requestsAnswer);
    }

    /**
     * Opens a chat between the two journals.
     */
    private function connect(): void
    {
        $this->actor();

        $code = LinkSecret::make();

        $this->invite($this->newActor(), $code);

        $link = $this->app->make(JournalJoiner::class)->join(JoinJournalData::new($this->linkOf($code)));

        $this->guest = JournalLink::query()->findOrFail($link->id);
        $this->host = JournalLink::query()->where('role', JournalLinkRole::Host)->sole();
    }

    /**
     * Writes in the chat of the link as who shared it there, and gives the id of the message.
     */
    private function write(JournalLink $link, string $body, UploadedFile ...$files): string
    {
        return $this->as($link, fn (): string => $this->domain(InboxesApi::class)
            ->send($link->inbox_id->get(), $body, new None(), new None(), new None(), ...$files)
            ->id);
    }

    /**
     * What the files in the chat of the link hold, by their names.
     *
     * @param  JournalLink  $link
     * @return array<string, string>
     */
    private function filesIn(JournalLink $link): array
    {
        $filters = MessageFilters::inInbox($link->inbox_id->get())->withQuoteAndFiles();

        return $this->domain(InboxesApi::class)->findMessages($filters)
            ->flatMap(static fn (MessageContract $message): Collection => $message->attachedUploads())
            ->mapWithKeys(static fn (UploadContract $file): array => [$file->name => $file->readableText()->get()])
            ->all();
    }

    /**
     * Does the work as who shared the chat of the link.
     */
    private function as(JournalLink $link, Closure $work): mixed
    {
        return $this->app->make(CurrentActor::class)->actingAs($link->actor_id, $work);
    }

    /**
     * Leaves the chat of the link on that side.
     */
    private function leave(JournalLink $link): void
    {
        $this->app->make(CommandBus::class)->dispatch(new LeaveJournalLinkCommand($link->id));
    }

    /**
     * The guest exchanges with the host once.
     */
    private function exchange(): void
    {
        $this->app->make(HostExchanger::class)->exchange($this->guest->id);
    }

    /**
     * The messages in the chat of the link, the oldest first.
     *
     * @param  JournalLink  $link
     * @return list<MessageContract>
     */
    private function messagesIn(JournalLink $link): array
    {
        $filters = MessageFilters::inInbox($link->inbox_id->get());

        return $this->domain(InboxesApi::class)->findMessages($filters)->values()->all();
    }

    /**
     * Reads the messages in the chat of the link as who shared it there.
     */
    private function readIn(JournalLink $link): void
    {
        $versions = array_column($this->messagesIn($link), 'version', 'id');

        $this->as($link, fn () => $this->domain(InboxesApi::class)->read($link->inbox_id->get(), $versions));
    }

    /**
     * Whether somebody else in the chat of the link has not read its newest message.
     */
    private function awaitsOthers(JournalLink $link): bool
    {
        return $this->as($link, function () use ($link): bool {
            $viewer = $this->app->make(CurrentActor::class)->actor();
            $filters = MessageFilters::inInbox($link->inbox_id->get())->withDelivery($viewer);

            return $this->domain(InboxesApi::class)->findMessages($filters)->last()->awaitsOthers();
        });
    }

    /**
     * The reactions to the messages in the chat of the link.
     *
     * @param  JournalLink  $link
     * @return list<Reaction>
     */
    private function reactionsIn(JournalLink $link): array
    {
        $filters = MessageFilters::inInbox($link->inbox_id->get())->withReactions();

        return $this->domain(InboxesApi::class)->findMessages($filters)
            ->flatMap(static fn (MessageContract $message): Collection => $message->givenReactions())
            ->map(static fn (MessageReactionContract $given): Reaction => $given->reaction)
            ->values()
            ->all();
    }

    /**
     * What the messages in the chat of the link say.
     *
     * @param  JournalLink  $link
     * @return list<string>
     */
    private function bodiesIn(JournalLink $link): array
    {
        return array_column($this->messagesIn($link), 'body');
    }
}
