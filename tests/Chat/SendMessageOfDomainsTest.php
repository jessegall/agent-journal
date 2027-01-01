<?php

declare(strict_types=1);

namespace Tests\Chat;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Tests\Support\CountsQueriesOfMessages;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateMessageCommand::class)]
final class SendMessageOfDomainsTest extends EngineTestCase
{
    use CountsQueriesOfMessages;
    use SeedsAccounts;

    /**
     * The queries of one message in a chat of a user alone, with everything that listens to it, among them the one look
     * for tasks that wait for an answer of its writer.
     */
    private const int QUERIES_ALONE = 11;

    /**
     * The queries of one message to an agent, with the card for its next tool, the unread count on the chat's tab and
     * what the agent has to do first, and without the reply and the links the workers make afterwards.
     */
    private const int QUERIES_WITH_AGENT = 27;

    public function test_sending_a_message_takes_no_more_queries_than_it_needs(): void
    {
        Queue::fake();

        $this->assertQueriesOfSend(self::QUERIES_ALONE, $this->actor());
    }

    public function test_sending_a_message_to_an_agent_takes_no_more_queries_than_it_needs(): void
    {
        Queue::fake();

        $this->assertQueriesOfSend(self::QUERIES_WITH_AGENT, $this->actor(), $this->agentActor());
    }
}
