<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Commands;

use Domain\Terminals\Commands\RefuseTerminalStart\RefuseTerminalStartCommand;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RefuseTerminalStartCommand::class)]
final class RefuseTerminalStartTest extends EngineTestCase
{
    use TakesStarts;

    public function test_a_refused_start_keeps_its_reason_and_is_not_offered_again(): void
    {
        [$key, $chat] = $this->waitingChat();

        $this->dispatch(new RefuseTerminalStartCommand($chat->id, 'The account was taken away.'));

        $this->assertSame('The account was taken away.', $chat->fresh()->start_failure->get());
        $this->assertFalse($chat->fresh()->canStartAgain());

        $this->withToken($key)->postJson('/terminal/starts', [], $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('starts', []);
    }
}
