<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Drivers;

use App\Engine\Docker\Dtos\ContainerStart;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Drivers\Commands\RemoveLeftBehindContainers\RemoveLeftBehindContainersCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Docker\AgentContainerRecording;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An old agent container whose session is not active here is removed, and the container of an active session stays.
 */
#[TestsCommand(RemoveLeftBehindContainersCommand::class)]
final class RemoveLeftBehindContainersTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_old_container_of_a_session_not_here_is_removed(): void
    {
        $docker = $this->dockerWithContainerOf((string) Str::ulid());

        $this->sweep();

        $this->assertSame(1, $docker->removals);
    }

    public function test_the_container_of_an_active_session_stays(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $docker = $this->dockerWithContainerOf($session->id);

        $this->sweep();

        $this->assertSame(0, $docker->removals);
    }

    /**
     * The recorded engine, holding one agent container made long ago for the session.
     */
    private function dockerWithContainerOf(string $sessionId): AgentContainerRecording
    {
        $docker = new AgentContainerRecording();
        $docker->install();
        $labels = [AgentContainerService::SESSION_LABEL => $sessionId];
        $docker->existing(new ContainerStart('alpine:3.20', 'left-behind', ['sleep', '300'], labels: $labels));

        return $docker;
    }

    private function sweep(): void
    {
        $sweep = new RemoveLeftBehindContainersCommand();

        $this->journal->asSystem($sweep, 'left behind containers');
    }
}
