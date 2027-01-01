<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Entries;

use Domain\Chat\Entries\BulkMessageReader;
use Domain\Chat\Enums\MessageDelivery;
use Domain\Chat\Tests\Support\SendsBulkMessages;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(BulkMessageReader::class)]
final class BulkMessageReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SendsBulkMessages;

    /**
     * An agent the sender started.
     */
    private AgentResource $child;

    private string $childInboxId;

    /**
     * Agents somebody else works with.
     *
     * @var array{AgentResource, AgentResource}
     */
    private array $others;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        // The agents only write here; none of them is started.
        Queue::fake([ReplyToMessage::class]);

        $this->openSenderChat();

        [$this->child, $this->childInboxId] = $this->startedChild();

        $this->others = [$this->otherAgent(), $this->otherAgent()];

        // The first read fills what is kept for a while, such as the members of the chat.
        $this->entriesInChat();
    }

    public function test_a_message_to_several_agents_is_one_card_and_takes_no_query_more_for_each(): void
    {
        $agents = [$this->child, ...$this->others];

        $this->sendToAll(array_slice($agents, 0, 2));

        $forTwo = $this->tablesAskedBy($this->entriesInChat(...));

        $this->sendToAll($agents, 'The second one.');

        $entries = [];

        $forFive = $this->tablesAskedBy(function () use (&$entries): void {
            $entries = $this->entriesInChat();
        });

        [$first, $second] = $entries;

        $this->assertSame(['bulk-message', 'bulk-message'], array_column($entries, 'type'));
        $this->assertStringContainsString('<strong>main</strong>', $first['html']);
        $this->assertSame('The second one.', $second['text']);
        $this->assertSame(array_column($agents, 'name'), data_get($second, 'receivers.*.author.name'));
        $this->assertSame($forTwo, $forFive);
    }

    public function test_a_line_says_how_far_the_message_came_and_opens_the_talk_at_it(): void
    {
        [$reader, $answering] = $this->others;

        $this->sendToAll([$this->child, $reader, $answering]);

        [$ofChild, $ofReader, $ofAnswering] = $this->entriesInChat()[0]['receivers'];

        $this->readAs($reader, self::inboxIdIn($ofReader), $ofReader['messageId']);
        $this->answerAs($answering, self::inboxIdIn($ofAnswering), 'Merged.', $ofAnswering['messageId']);

        $states = array_column(array_column($this->entriesInChat()[0]['receivers'], 'delivery'), 'state');
        $expected = [MessageDelivery::Delivered, MessageDelivery::Read, MessageDelivery::Replied];

        $this->assertSame(array_column($expected, 'value'), $states);

        $this->get($ofReader['href'])->assertInertia(fn (AssertableInertia $page) => $page
            ->where('agentMessages.messages.0.id', $ofReader['messageId'])
            ->etc());

        $this->get($ofChild['href'])->assertInertia(fn (AssertableInertia $page) => $page
            ->has('childMessages', 2)
            ->where('childMessages.1.id', fn (string $id): bool => str_ends_with($ofChild['href'], "/{$id}"))
            ->etc());
    }

    public function test_an_answer_stands_in_a_card_of_its_own_that_names_the_message(): void
    {
        [$other] = $this->others;

        $this->sendToAll([$other], 'Alone for you.');
        $this->sendToAll([$this->child, $other]);

        [$box, $card] = $this->entriesInChat();

        [$ofChild, $ofOther] = $card['receivers'];

        $this->answerAs($other, self::inboxIdIn($box), 'Merged.', $ofOther['messageId']);
        $this->answerAs($this->child, $this->childInboxId, 'Merged too.', $ofChild['messageId']);

        [$before, $same, $fromOther, $fromChild] = $this->entriesInChat();

        $this->assertSame(['talk', 'Alone for you.'], [$before['type'], $before['text']]);
        $this->assertSame([$card['id'], 2], [$same['id'], count($same['receivers'])]);
        $this->assertSame(['talk', 'Merged.'], [$fromOther['type'], $fromOther['text']]);
        $this->assertSame($ofOther['messageId'], $fromOther['answered']['id']);
        $this->assertSame(['talk', 'Merged too.'], [$fromChild['type'], $fromChild['text']]);
        $this->assertSame($ofChild['messageId'], $fromChild['answered']['id']);
    }

    public function test_a_message_to_one_agent_and_one_that_is_deleted_make_no_line(): void
    {
        $this->sendToAll([$this->others[0]]);

        $this->assertSame(['talk'], array_column($this->entriesInChat(), 'type'));

        $this->sendToAll($this->others, 'For both.');

        [, $card] = $this->entriesInChat();

        foreach ($card['receivers'] as $place => $receiver) {
            $inboxId = self::inboxIdIn($receiver);

            $this->asActor(
                $this->sender,
                fn () => $this->domain(InboxesApi::class)->deleteMessage($inboxId, $receiver['messageId']),
            );

            $left = array_column($this->entriesInChat(), 'receivers', 'type');

            $this->assertCount(1 - $place, $left['bulk-message'] ?? []);
        }
    }

    /**
     * The inbox the address of the card or receiver opens.
     *
     * @param  array{href: string}  $receiver
     * @return string
     */
    private static function inboxIdIn(array $receiver): string
    {
        $path = (string) parse_url($receiver['href'], PHP_URL_PATH);

        return explode('/', $path)[4];
    }
}
