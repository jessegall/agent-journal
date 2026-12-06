<?php

declare(strict_types=1);

namespace Tests\Unit\Engine;

use App\Access\Contracts\JournalAdmission;
use App\Access\Dtos\FrameGrant;
use App\Actors\ActorReference;
use App\Actors\ActorStore;
use App\Actors\SystemActor;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\States\Data\StackTarget;
use App\States\Engine\Engine\EngineAccess;
use App\States\Engine\Exceptions\EngineAccessRefused;
use PHPUnit\Framework\TestCase;
use Tests\Support\Projects\BuildsCurrentProject;

/**
 * The engine addresses only what it was granted: nothing by default, one frame's target, or one maintenance scope.
 */
final class EngineAccessTest extends TestCase
{
    use BuildsCurrentProject;

    public function test_with_no_grant_every_target_and_capability_is_refused(): void
    {
        $access = $this->access();

        $this->assertRefused(fn () => $access->assertTargetGranted(new StackTarget('a', 's')));
        $this->assertRefused(fn () => $access->assertCleanupGranted('starts.silence'));
    }

    public function test_a_frame_grant_allows_its_target_only(): void
    {
        $access = $this->access();

        $access->withinGrant(new FrameGrant(new StackTarget('a', 's'), 'frame-1'), function () use ($access): void {
            $access->assertTargetGranted(new StackTarget('a', 's'));
            $this->assertSame('frame-1', $access->frameGrantFor(new SystemActor())->get()->frameId);
            $this->assertTrue($access->frameGrantFor(ActorReference::forAgent(SystemActor::ID))->isEmpty());
            $this->assertRefused(fn () => $access->assertTargetGranted(new StackTarget('a', 'other')));
            $this->assertRefused(fn () => $access->assertCleanupGranted('starts.silence'));
        });
    }

    public function test_a_maintenance_grant_allows_its_capability_only(): void
    {
        $access = $this->access();

        $access->withinCleanup('starts.silence', function () use ($access): void {
            $access->assertCleanupGranted('starts.silence');
            $this->assertRefused(fn () => $access->assertCleanupGranted('other'));
            $this->assertRefused(fn () => $access->assertTargetGranted(new StackTarget('a', 's')));
        });
    }

    public function test_clear_takes_the_grant_back(): void
    {
        $access = $this->access();

        $access->withinGrant(new FrameGrant(new StackTarget('a', 's'), 'frame-1'), function () use ($access): void {
            $access->clear();

            $this->assertRefused(fn () => $access->assertTargetGranted(new StackTarget('a', 's')));
        });
    }

    private function access(): EngineAccess
    {
        return new EngineAccess($this->currentProject(
            new ActorStore(),
            $this->createStub(AgentProjects::class),
            $this->createStub(JournalAdmission::class),
        ));
    }

    private function assertRefused(callable $check): void
    {
        try {
            $check();
            $this->fail('The engine was not refused.');
        } catch (EngineAccessRefused) {
            $this->addToAssertionCount(1);
        }
    }
}
