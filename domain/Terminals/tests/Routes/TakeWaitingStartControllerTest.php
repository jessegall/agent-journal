<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Commands\NoteOwnFlags\NoteOwnFlagsCommand;
use Domain\Terminals\Http\Controllers\TakeWaitingStartController;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeWaitingStartController::class)]
final class TakeWaitingStartControllerTest extends EngineTestCase
{
    use TakesStarts;

    public function test_the_first_program_takes_the_start_and_the_second_is_refused(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);
        $taking = $this->takingOf($chat);

        $this->withToken($key)->postJson($path, $taking, $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('token', '')
            ->assertJsonPath('skipFlag', null)
            ->assertJsonPath('previousRun', $taking['previousRun']);

        $this->withToken($key)->postJson($path, $taking, $this->machineHeader())->assertConflict();

        $this->assertTrue($chat->fresh()->runs_without_terminal);
    }

    public function test_a_chat_started_with_flags_of_its_own_is_left_for_its_terminal(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $this->dispatch(new NoteOwnFlagsCommand($chat->id));

        $this->withToken($key)->postJson($path, $this->takingOf($chat->fresh()), $this->machineHeader())
            ->assertConflict();

        $this->assertFalse($chat->fresh()->runs_without_terminal);
        $this->assertTrue($chat->fresh()->start_failure->isDefined());
    }

    public function test_a_start_of_an_older_run_or_version_is_refused(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);

        $older = [
            ...$this->takingOf($chat),
            'version' => $chat->version + 1,
        ];

        $this->withToken($key)->postJson($path, $older, $this->machineHeader())->assertConflict();

        $this->assertFalse($chat->fresh()->runs_without_terminal);
    }

    public function test_another_user_and_another_machine_are_refused(): void
    {
        [$key, $chat] = $this->waitingChat();
        $path = '/terminal/starts/'.strtolower($chat->id);
        $taking = $this->takingOf($chat);
        $elsewhere = $this->machineHeader('fedcba9876543210fedcba9876543210');

        $this->withToken($key)->postJson($path, $taking, $elsewhere)->assertConflict();

        $other = $this->linkedFolderKey($this->newActor(), '/Users/other/journal');

        $this->withToken($other)->postJson($path, $taking, $this->machineHeader())->assertConflict();

        $this->assertFalse($chat->fresh()->runs_without_terminal);
    }
}
