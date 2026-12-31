<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsOutsiders;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Mcp\Tools\IndexMessagesTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Laravel\Mcp\Request;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(IndexMessagesTool::class)]
final class IndexMessagesToolTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsOutsiders;

    public function test_the_messages_you_have_not_read_come_first_a_page_at_a_time(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $inbox = $this->inboxWith($viewer, $writer);
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($writer, fn () => $inboxes->send($inbox->id, 'Waiting'));

        $inboxes->send($inbox->id, 'Mine');

        JournalServer::tool(IndexMessagesTool::class, [
            'inbox' => $inbox->id,
            'page_size' => 1,
        ])
            ->assertSee(['"number":1', '"body":"Waiting"', '"total":2'])
            ->assertDontSee('"body":"Mine"');

        JournalServer::tool(IndexMessagesTool::class, [
            'inbox' => $inbox->id,
            'filter' => 'replies',
        ])
            ->assertSee('"total":0');
    }

    public function test_narration_is_left_out_unless_it_is_asked_for(): void
    {
        $viewer = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($viewer, $agent);
        $inboxes = $this->domain(InboxesApi::class);
        $copy = new Some(MessageCopy::narration());

        $this->asActor($agent, static fn () => $inboxes->send($inbox->id, 'On my way', copy: $copy));
        $this->asActor($agent, static fn () => $inboxes->send($inbox->id, 'The report'));

        JournalServer::tool(IndexMessagesTool::class, ['inbox' => $inbox->id])
            ->assertSee(['"total":1', 'The report'])
            ->assertDontSee('On my way');

        JournalServer::tool(IndexMessagesTool::class, [
            'inbox' => $inbox->id,
            'filter' => 'narration',
        ])
            ->assertSee(['"total":1', 'On my way'])
            ->assertDontSee('The report');
    }

    public function test_the_unread_messages_go_on_into_the_read_ones_from_page_to_page(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $inbox = $this->inboxWith($viewer, $writer);
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($inbox->id, 'Read 1');

        $this->asActor($writer, fn () => $inboxes->send($inbox->id, 'Unread 2'));

        $inboxes->send($inbox->id, 'Read 3');

        foreach ([4, 5] as $number) {
            $this->travel(1)->seconds();

            $this->asActor($writer, fn () => $inboxes->send($inbox->id, "Unread {$number}"));
        }

        $inboxes->send($inbox->id, 'Read 6');

        $pages = array_map($this->numbersOn($inbox->id, ?, 2), [1, 2, 3, 4]);

        $this->assertSame([[2, 4], [5, 6], [3, 1], []], $pages);
    }

    public function test_a_page_reads_each_message_no_more_than_to_count_it_and_to_see_whether_it_is_unread(): void
    {
        $viewer = $this->actor();
        $writer = $this->newActor();
        $inbox = $this->inboxWith($viewer, $writer);
        $inboxes = $this->domain(InboxesApi::class);

        $this->fillInbox($inbox->id, $viewer, 30);

        $this->asActor($writer, fn () => $inboxes->send($inbox->id, 'Waiting'));

        $read = $this->recordsReadFrom('messages', fn () => $this->numbersOn($inbox->id, 1, 5));

        // The 31 messages twice, the unread one of the page and the read ones after it, past the unread one.
        $this->assertLessThanOrEqual(2 * 31 + 1 + 6, $read);
    }

    public function test_without_an_inbox_it_lists_what_waits_over_all_chats_of_the_reader_alone(): void
    {
        $user = $this->actor();
        $reader = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);

        foreach (['First chat', 'Second chat'] as $label) {
            $inboxes->send($this->openInbox($label, [$user, $reader])->id, "Waits in {$label}");
        }

        $inboxes->send($this->openInbox('Other chat', [$user])->id, 'Waits for nobody');

        $this->asActor($reader, static fn () => JournalServer::tool(IndexMessagesTool::class)
            ->assertHasNoErrors()
            ->assertSee(['Waits in First chat', 'Waits in Second chat'])
            ->assertDontSee('Waits for nobody'));

        $this->asActor($user, static fn () => JournalServer::tool(IndexMessagesTool::class)->assertDontSee('Waits in'));
    }

    public function test_the_messages_of_a_chat_of_someone_else_are_refused(): void
    {
        $this->actor();

        $writer = $this->newActor();
        $inbox = $this->inboxWith($writer);

        $this->asActor($writer, fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Open'));

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(IndexMessagesTool::class, ['inbox' => $inbox->id])
            ->assertHasErrors()
            ->assertDontSee('Open'));

        JournalServer::tool(IndexMessagesTool::class, ['inbox' => $inbox->id])->assertSee('Open');
    }

    public function test_a_message_from_another_journal_says_so_in_the_list(): void
    {
        $user = $this->actor();
        $outsider = $this->outsider('Bolt');
        $inbox = $this->sharedInbox($outsider, $user);
        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($inbox->id, 'Mine');

        $this->asActor($outsider, static fn () => $inboxes->send($inbox->id, 'Theirs'));
        $this->asActor($outsider, static fn () => $inboxes->send($inbox->id, 'Theirs again'));

        $items = $this->itemsOf(['inbox' => $inbox->id]);
        $fromOutsider = array_values(array_filter(
            $items,
            fn (array $item): bool => $item['from'] === $outsider->actorId(),
        ));
        $fromUser = array_values(array_filter(
            $items,
            fn (array $item): bool => $item['from'] === $user->actorId(),
        ));

        $this->assertCount(2, $fromOutsider);

        foreach ($fromOutsider as $item) {
            $this->assertStringContainsString('Bolt of Journal of Ada', $item['outside']);
        }

        $this->assertArrayNotHasKey('outside', $fromUser[0]);
    }

    /**
     * The numbers of the messages the tool gives on the page, in their order.
     *
     * @param  string  $inboxId
     * @param  int  $page
     * @param  int  $size
     * @return list<int>
     */
    private function numbersOn(string $inboxId, int $page, int $size): array
    {
        $items = $this->itemsOf([
            'inbox' => $inboxId,
            'page' => $page,
            'page_size' => $size,
        ]);

        return array_column($items, 'number');
    }

    /**
     * What the list gives for the arguments.
     *
     * @param  array<string, mixed>  $arguments
     * @return list<array<string, mixed>>
     */
    private function itemsOf(array $arguments): array
    {
        $tool = $this->app->make(IndexMessagesTool::class);
        $response = $this->app->call($tool->handle(...), ['request' => new Request($arguments)]);

        return json_decode((string) $response->content(), true)['items'];
    }
}
