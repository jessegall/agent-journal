<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Migrations;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\RecordTurnDelivery\RecordTurnDeliveryCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\DeliveryObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\TurnDeliveryStatus;
use Domain\Core\Agents\Jobs\EndLateStarts;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject('domain/Core/Agents/database/migrations/2027_03_22_120200_give_the_starts_from_before_their_begin.php')]
final class StartsFromBeforeTheirBeginTest extends EngineTestCase
{
    use SeedsStarts;

    public function test_a_message_refused_without_a_word_is_ended_and_its_writer_hears_it_once(): void
    {
        Queue::fake();

        $this->app->instance(DriverLauncher::class, new RecordedDriver([]));

        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Tim');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $above = $this->actor();
        $inboxId = $this->openInbox('Work', [$agent, $above])->id;
        $inboxes = $this->domain(InboxesApi::class);
        $message = $this->asActor($above, fn () => $inboxes->send($inboxId, 'Run the tests'));
        $observation = new DeliveryObservation($message->id, [$message->id], TurnDeliveryStatus::Waiting);

        $this->dispatch(new RecordTurnDeliveryCommand($agent->actorId(), $inboxId, $observation, []));

        $this->travel(1)->days();

        $migration = require base_path(
            'domain/Core/Agents/database/migrations/2027_03_22_120200_give_the_starts_from_before_their_begin.php',
        );

        $migration->up();

        $this->app->call([new EndLateStarts(), 'handle']);
        $this->app->call([new EndLateStarts(), 'handle']);

        $said = $inboxes->findMessages(MessageFilters::inInbox($inboxId)->writtenBy($agent));

        $this->assertSame(AgentStartStatus::Failed, $this->startOf($agent)->status);
        $this->assertCount(1, $said);
        $this->assertStringContainsString('5', $this->startOf($agent)->failure->get()->reason);
    }
}
