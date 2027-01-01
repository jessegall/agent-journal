<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Demos\Commands\KeepDemoContainers\KeepDemoContainersCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Data\DemoContainersData;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepDemoContainersCommand::class)]
final class KeepDemoContainersTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_containers_made_for_a_stopped_run_are_due_to_be_removed(): void
    {
        $demo = $this->demo();

        $this->dispatch(new StopDemoCommand($demo->id));

        $this->dispatch(new KeepDemoContainersCommand($demo->id, DemoContainersData::new(1, 'app-id', new Some('relay-id'))));

        $this->assertSame('app-id', $this->kept($demo)->app_container_id);
        $this->assertNotNull($this->kept($demo)->deadline_at);
    }
}
