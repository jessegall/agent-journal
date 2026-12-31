<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use Domain\Terminals\Http\Controllers\ListWaitingStartsController;
use Domain\Terminals\Tests\Concerns\TakesStarts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ListWaitingStartsController::class)]
final class ListWaitingStartsControllerTest extends EngineTestCase
{
    use TakesStarts;

    public function test_the_machine_of_the_last_run_is_told_of_a_waiting_start(): void
    {
        [$key, $chat] = $this->waitingChat();

        $this->withToken($key)->postJson('/terminal/starts', [], $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('starts.0.chat', strtolower($chat->id))
            ->assertJsonPath('starts.0.previousRun', strtolower($chat->driver_run_id));
    }

    public function test_the_key_of_another_project_of_the_owner_neither_hears_of_nor_takes_the_start(): void
    {
        [, $chat] = $this->waitingChat();
        $other = $this->linkedFolderKey($this->actor(), '/Users/someone/other');

        $this->withToken($other)->postJson('/terminal/starts', [], $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('starts', []);

        $this->withToken($other)
            ->postJson('/terminal/starts/'.strtolower($chat->id), $this->takingOf($chat), $this->machineHeader())
            ->assertConflict();
    }

    public function test_what_it_says_is_kept_by_nobody(): void
    {
        [$key] = $this->waitingChat();

        $response = $this->withToken($key)->postJson('/terminal/starts', [], $this->machineHeader())->assertOk();

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_another_machine_is_told_of_nothing(): void
    {
        [$key] = $this->waitingChat();

        $this->withToken($key)
            ->postJson('/terminal/starts', [], $this->machineHeader('fedcba9876543210fedcba9876543210'))
            ->assertOk()
            ->assertJsonPath('starts', []);
    }

    public function test_the_key_of_another_user_is_told_of_nothing(): void
    {
        $this->waitingChat();

        $other = $this->linkedFolderKey($this->newActor(), '/Users/other/journal');

        $this->withToken($other)->postJson('/terminal/starts', [], $this->machineHeader())
            ->assertOk()
            ->assertJsonPath('starts', []);
    }
}
