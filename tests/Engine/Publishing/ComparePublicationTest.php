<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Enums\PublicationMode;
use App\Engine\Publishing\Events\PublicationCompared;
use App\Engine\Publishing\Models\AgentPublication;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(ComparePublicationCommand::class)]
final class ComparePublicationTest extends EngineTestCase
{
    public function test_an_agent_is_behind_while_its_files_would_change_and_not_once_they_are_the_same_again(): void
    {
        [$actorId, $inUse] = $this->published(PublicationMode::ByHand);

        $this->assertFalse($this->isBehind($actorId));

        $this->recordEvents();
        $this->dispatch(new ComparePublicationCommand($actorId, 'changed'));

        $this->assertTrue($this->isBehind($actorId));

        $this->assertRaised(
            PublicationCompared::class,
            static fn (PublicationCompared $event): bool => $event->isBehind,
        );

        $this->dispatch(new ComparePublicationCommand($actorId, $inUse));

        $this->assertFalse($this->isBehind($actorId));
    }

    public function test_a_version_that_published_by_itself_keeps_what_waits_for_review(): void
    {
        [$actorId] = $this->published(PublicationMode::ByHand);

        $this->dispatch(new ComparePublicationCommand($actorId, 'with-an-agents-edit'));
        $this->publish($actorId, PublicationMode::Automatically);

        $this->assertTrue($this->isBehind($actorId));

        $this->publish($actorId, PublicationMode::ByHand);

        $this->assertFalse($this->isBehind($actorId));
    }

    public function test_a_changed_skill_compares_the_agents_that_run_and_a_stopped_one_once_it_starts(): void
    {
        [$runningId] = $this->published(PublicationMode::ByHand);
        [$stoppedId] = $this->published(PublicationMode::ByHand);

        $this->startRun($runningId);
        $this->createSkill();

        $this->assertTrue($this->isBehind($runningId));
        $this->assertFalse($this->isBehind($stoppedId));

        $this->startRun($stoppedId);

        $this->assertTrue($this->isBehind($stoppedId));
    }

    /**
     * Adds a skill, which every agent gets.
     */
    private function createSkill(): void
    {
        $data = CreateSkillData::new(name: 'Deploy', description: 'Read before deploying.', body: '# Deploy');

        $this->dispatch(new CreateSkillCommand($data));
    }

    /**
     * Opens a run of the actor's driver.
     */
    private function startRun(string $actorId): void
    {
        $tokenHash = DriverRun::hashOf("token-{$actorId}");

        $this->dispatch(new CreateDriverRunCommand($actorId, 'chat', $tokenHash, AppServerDriver::class));
    }

    /**
     * An actor with a first version of its files in use: its id and that version's digest.
     *
     * @param  PublicationMode  $mode
     * @return array{0: string, 1: string}
     */
    private function published(PublicationMode $mode): array
    {
        $actorId = $this->actor()->actorId();

        $digest = $this->publish($actorId, $mode);

        return [$actorId, $digest];
    }

    /**
     * Puts a version without files in use and gives its digest.
     */
    private function publish(string $actorId, PublicationMode $mode): string
    {
        $data = CreatePublicationVersionData::new([]);

        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $data, $mode));

        return $data->digest();
    }

    /**
     * Whether the actor's publication counts as behind.
     */
    private function isBehind(string $actorId): bool
    {
        return AgentPublication::query()->forActor($actorId)->behind()->exists();
    }
}
