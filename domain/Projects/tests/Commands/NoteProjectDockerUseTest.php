<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\NoteProjectDockerUse\NoteProjectDockerUseCommand;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteProjectDockerUseCommand::class)]
final class NoteProjectDockerUseTest extends EngineTestCase
{
    use SeedsDockerWriters;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        config(['projects.docker_root' => storage_path('framework/testing/project-docker')]);
    }

    public function test_the_store_the_actor_holds_counts_as_used_now(): void
    {
        $this->freezeSecond();

        $agent = $this->dockerWriter();

        $this->startAgent($agent);
        $this->useDocker($agent);
        $this->travel(2)->hours();

        $this->dispatch(new NoteProjectDockerUseCommand($agent->actorId()));

        $this->assertTrue($this->dockerStores()->firstOrFail()->used_at->equalTo(now()));
    }
}
