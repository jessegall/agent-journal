<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\RecordFirstMessageFailure\RecordFirstMessageFailureCommand;
use App\Agents\Commands\RetryFirstMessage\RetryFirstMessageCommand;
use App\Agents\Exceptions\FirstMessageRetryRefused;
use App\Bus\Contracts\CommandBus;
use App\Models\Agents\FirstMessageDelivery;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A new chat's first message whose delivery failed is kept with why and sent again once: a second retry, or a
 * retry of a message that never failed, is refused, so the chat never gets it twice (story 'Start and send').
 */
#[TestsCommand(RetryFirstMessageCommand::class)]
final class RetryFirstMessageTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_failed_first_message_is_retried_once_and_a_second_retry_is_refused(): void
    {
        $agent = $this->journal->owner()->idleAgent('Writer')->agentCalled('Writer');
        $commands = $this->app->make(CommandBus::class);
        $commands->run(
            new RecordFirstMessageFailureCommand($agent->id, '01JINBOX000000000000000001', 'Fix it.', 'gone'),
        );

        $commands->run(new RetryFirstMessageCommand($agent->id));

        $delivery = FirstMessageDelivery::query()->where('agent_id', $agent->id)->sole();
        $this->assertSame(
            ['Fix it.', 'gone', true],
            [$delivery->body, $delivery->failure, $delivery->retried_at !== null],
        );
        $this->journal->assertRefused(
            FirstMessageRetryRefused::class,
            fn () => $commands->run(new RetryFirstMessageCommand($agent->id)),
        );
    }

    public function test_a_first_message_that_never_failed_is_not_retried(): void
    {
        $agent = $this->journal->owner()->idleAgent('Writer')->agentCalled('Writer');

        $this->journal->assertRefused(
            FirstMessageRetryRefused::class,
            fn () => $this->app->make(CommandBus::class)->run(new RetryFirstMessageCommand($agent->id)),
        );
    }
}
