<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Data\DialogReferenceData;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\JournalLinks\Enums\LinkEnding;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Http\Dialogs\InviteJournalDialog;
use Domain\JournalLinks\Http\Extensions\JournalChatConnection;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Tests\Support\SeedsJournalLinks;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalChatConnection::class)]
final class JournalChatConnectionTest extends EngineTestCase
{
    use SeedsJournalLinks;

    public function test_a_chat_that_stands_only_here_has_no_other_place(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->createFor($actor, 'Alone', $actor);

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('connection', null));
    }

    public function test_a_message_from_elsewhere_names_the_journal_of_its_writer(): void
    {
        $link = $this->linkOf($this->actor());

        $this->writeAs($this->remoteMember($link, 'Tobias'), $link, 'Hello.');
        $this->writeAs($this->remoteMember($link, 'Bolt', RemoteMemberType::Agent), $link, 'Hi.');

        $entries = $this->propsOf($link)['entries']['items'];

        $this->assertSame(['Tobias', 'Bolt'], array_column(array_column($entries, 'author'), 'name'));

        $this->assertSame(
            ['Journal of Ada', 'Journal of Ada'],
            array_column(array_column($entries, 'author'), 'journalName'),
        );

        $this->assertSame([true, false], array_column(array_column($entries, 'author'), 'isPerson'));
    }

    public function test_the_choice_to_let_agents_work_says_what_they_can_use_there(): void
    {
        $options = $this->propsOf($this->linkOf($this->actor()))['connection']['workOptions'];

        $this->assertNull($options[0]['line']);
        $this->assertSame(__('journal-links.work.uses_nothing'), $options[1]['line']);
    }

    public function test_the_chat_says_since_when_the_other_journal_is_away_and_what_waits(): void
    {
        $this->freezeSecond();

        $actor = $this->actor();
        $link = $this->linkOf($actor);

        $connected = $this->connectionOf($link);

        $this->assertSame('Journal of Ada', $connected['name']);
        $this->assertSame('connected', $connected['state']);
        $this->assertSame([], $connected['waitingIds']);
        $this->assertNull($connected['held']);
        $this->assertNull($connected['ending']);

        $messageId = $this->writeAs($actor, $link, 'Are you there?');

        $this->seedAsCommand(static fn () => $link->refresh()->markAway());

        $connection = $this->connectionOf($link);

        $this->assertSame('away', $connection['state']);
        $this->assertSame(now()->toIso8601String(), $connection['since']);
        $this->assertSame([$messageId], $connection['waitingIds']);
    }

    public function test_an_ended_chat_says_who_left_and_offers_a_new_invite(): void
    {
        $this->freezeSecond();

        $actor = $this->actor();

        $here = $this->linkOf($actor);
        $there = $this->linkOf($actor);
        $quiet = $this->linkOf($actor);

        $this->remoteMember($there, 'Tobias');

        $this->seedAsCommand(static function () use ($here, $there, $quiet): void {
            $here->leave();

            $there->end(LinkEnding::There);
            $quiet->end(LinkEnding::Quiet);
        });

        $ending = $this->connectionOf($there)['ending'];

        $this->assertSame('ended', $this->connectionOf($there)['state']);
        $this->assertSame('Tobias left', $ending['text']);
        $this->assertSame(now()->toIso8601String(), $ending['at']);
        $this->assertSame(DialogReferenceData::to(InviteJournalDialog::class)->key, $ending['dialog']['key']);

        $this->assertSame('You left', $this->connectionOf($here)['ending']['text']);
        $this->assertSame(__('journal-links.ending.quiet'), $this->connectionOf($quiet)['ending']['text']);
        $this->assertNull($this->connectionOf($quiet)['ending']['at']);
    }

    /**
     * A chat of the actor with a journal that understands every change.
     */
    private function linkOf(Actor $actor): JournalLink
    {
        $link = $this->hostLink($actor);

        $link->known_types = ['message.written', 'message.deleted', 'link.ended'];

        $link->save();

        return $link;
    }

    /**
     * Writes in the chat of the link as the actor, and gives the id of the message.
     */
    private function writeAs(Actor $actor, JournalLink $link, string $body): string
    {
        $send = fn (): string => $this->domain(InboxesApi::class)->send($link->inbox_id->get(), $body)->id;

        return $this->app->make(CurrentActor::class)->actingAs($actor->actorId(), $send);
    }

    /**
     * What the chat of the link shows of the other journal.
     *
     * @param  JournalLink  $link
     * @return array<string, mixed>
     */
    private function connectionOf(JournalLink $link): array
    {
        return $this->propsOf($link)['connection'];
    }

    /**
     * The values of the page of the chat.
     *
     * @param  JournalLink  $link
     * @return array<string, mixed>
     */
    private function propsOf(JournalLink $link): array
    {
        return $this->get("/chats/{$link->inbox_id->get()}")->viewData('page')['props'];
    }
}
