<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Automation\TurnMessageReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnMessageReader::class)]
final class TurnMessageReaderTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $agent;

    private string $chatId;

    public function test_a_turn_is_about_what_it_was_handed_and_what_the_agent_read_since(): void
    {
        $this->startChat();

        $before = $this->sent('Earlier');

        $this->read($before);
        $this->travel(1)->minutes();

        $this->workInRun($this->agent, $this->chatId);

        $handed = $this->sent('Now');
        $observation = new DeliveryObservation('now', [$handed->id], TurnDeliveryStatus::Accepted);

        $this->dispatch(new RecordTurnDeliveryCommand($this->agent->actorId(), $this->chatId, $observation));

        $meanwhile = $this->sent('Meanwhile');

        $this->assertSame([$handed->id], $this->idsOfTurn());

        $this->read($meanwhile);

        $this->assertSame([$handed->id, $meanwhile->id], $this->idsOfTurn());
    }

    #[WritesRecords('a run in a terminal, which only a program on a machine starts')]
    public function test_an_agent_without_a_turn_and_one_in_a_terminal_have_none(): void
    {
        $this->startChat();

        $this->assertSame([], $this->idsOfTurn());

        $run = $this->workInRun($this->agent, $this->chatId);

        $this->read($this->sent('Now'));

        $this->assertCount(1, $this->idsOfTurn());

        DriverRun::query()->whereKey($run->id)->update(['type' => DriverRunType::Terminal]);

        $this->assertSame([], $this->idsOfTurn());
    }

    /**
     * A chat of the acting user with an agent.
     */
    private function startChat(): void
    {
        $user = $this->actor();

        $this->agent = $this->agentActor();
        $this->chatId = $this->openInbox('Talk', $user, $this->agent)->id;
    }

    /**
     * The message the acting user writes.
     */
    private function sent(string $text): MessageHeader
    {
        return $this->domain(InboxesApi::class)->send($this->chatId, $text);
    }

    /**
     * Has the agent read the message.
     */
    private function read(MessageHeader $message): void
    {
        $this->asActor(
            $this->agent,
            fn () => $this->domain(InboxesApi::class)->read($this->chatId, [$message->id => $message->version]),
        );
    }

    /**
     * The messages the turn of the agent is about.
     *
     * @return list<string>
     */
    private function idsOfTurn(): array
    {
        return $this->app->make(TurnMessageReader::class)->idsOf($this->agent->actorId());
    }
}
