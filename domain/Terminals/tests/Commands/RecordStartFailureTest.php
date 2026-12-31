<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Data\SwitchWorkWithoutTerminalData;
use Domain\Terminals\Commands\RecordStartFailure\RecordStartFailureCommand;
use Domain\Terminals\Commands\SwitchWorkWithoutTerminal\SwitchWorkWithoutTerminalCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordStartFailureCommand::class)]
final class RecordStartFailureTest extends EngineTestCase
{
    use TakesStarts;

    #[TestWith(['Not logged in · Please run /login'])]
    #[TestWith(['Error: no rollout found for thread id 0199'])]
    public function test_a_start_that_fails_is_not_tried_again_and_the_chat_keeps_why(string $reason): void
    {
        [$key, $chat] = $this->waitingChat();

        $this->withToken($key)
            ->postJson('/terminal/starts/'.strtolower($chat->id), $this->takingOf($chat), $this->machineHeader())
            ->assertOk();

        $this->withToken('the-takers-own-token')
            ->postJson('/terminal/sessions/end', ['failure' => $reason])
            ->assertSuccessful();

        $this->dispatch(new WantTerminalStartCommand($chat->id));

        $failed = $chat->fresh();

        $this->assertSame($reason, $failed->start_failure->get());
        $this->assertTrue($failed->start_wanted_since->isEmpty());
        $this->assertFalse($failed->canStartAgain());

        $this->dispatch(new SwitchWorkWithoutTerminalCommand($chat->id, SwitchWorkWithoutTerminalData::new(true)));

        $this->assertTrue($chat->fresh()->start_failure->isEmpty());
    }
}
