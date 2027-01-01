<?php

declare(strict_types=1);

namespace Domain\Demos\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Demos\Commands\CreateDemo\CreateDemoCommand;
use Domain\Demos\Commands\DeleteDemo\DeleteDemoCommand;
use Domain\Demos\Commands\ForgetDemoContainers\ForgetDemoContainersCommand;
use Domain\Demos\Commands\KeepDemoContainers\KeepDemoContainersCommand;
use Domain\Demos\Commands\StopDemo\StopDemoCommand;
use Domain\Demos\Data\DemoContainersData;
use Domain\Demos\Data\DemoRunData;
use Domain\Demos\Exceptions\DemoRefused;
use Domain\Demos\Models\Demo;
use Domain\Demos\Tests\Support\SeedsDemos;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ForgetDemoContainersCommand::class)]
final class ForgetDemoContainersTest extends EngineTestCase
{
    use SeedsDemos;

    public function test_removed_containers_leave_nothing_due(): void
    {
        $demo = $this->demo();

        $this->dispatch(new KeepDemoContainersCommand($demo->id, DemoContainersData::new(1, 'app-id', new Some('relay-id'))));
        $this->dispatch(new StopDemoCommand($demo->id));

        $this->dispatch(new ForgetDemoContainersCommand($demo->id, DemoRunData::new(1)));

        $this->assertNull($this->kept($demo)->app_container_id);
        $this->assertNull($this->kept($demo)->deadline_at);
    }

    public function test_a_deleted_demo_takes_room_until_its_files_are_removed(): void
    {
        $demo = $this->demo();
        $data = $this->demoData(commit: str_repeat('a', 40));
        $next = new CreateDemoCommand($demo->projectId, $data, 8 * 1024 ** 3 - 1024 ** 2);

        $this->dispatch(new CreateDemoCommand($demo->projectId, $this->demoData(commit: str_repeat('b', 40)), 1));
        $large = Demo::query()->whereKeyNot($demo->id)->sole();
        $this->dispatch(new DeleteDemoCommand($large->id));

        $this->assertNotNull($this->kept($large->asResource())->deadline_at);

        try {
            $this->dispatch($next);
            $this->fail('The room was given away before the files were removed.');
        } catch (DemoRefused) {
        }

        $this->dispatch(new ForgetDemoContainersCommand($large->id, DemoRunData::new(1)));

        $this->assertNull($this->kept($large->asResource())->deadline_at);
        $this->assertSame(0, $this->kept($large->asResource())->source_bytes);
    }
}
