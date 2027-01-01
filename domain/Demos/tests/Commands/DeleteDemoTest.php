<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Commands\DeleteDemo\DeleteDemoCommand;
use Domain\Demos\Enums\DemoState;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteDemoCommand::class)]
final class DeleteDemoTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_a_deleted_demo_keeps_its_names_and_the_commit_can_have_a_new_one(): void
    {
        $demo = $this->demo();

        $this->dispatch(new DeleteDemoCommand($demo->id));

        $next = $this->dispatch(new CreateDemoCommand($demo->projectId, $this->demoData()));

        $this->assertSame(DemoState::Deleted, $this->kept($demo)->state);
        $this->assertNotSame($demo->slug, $next->slug);
        $this->assertNotSame($demo->hostName, $next->hostName);
    }
}
