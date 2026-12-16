<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Commands\ReleaseProjectDocker\ReleaseProjectDockerCommand;
use Domain\Projects\Enums\ProjectDockerState;
use Domain\Projects\Tests\Support\SeedsDockerWriters;

#[CommandTest(ReleaseProjectDockerCommand::class)]
final class ReleaseProjectDockerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_holder_lets_go_and_the_store_keeps_its_data(): void
    {
        $checkout = $this->checkoutOf($this->dockerWriter());

        $this->dispatch(new GrantProjectDockerCommand($checkout->project_id, $checkout->storage_id, 'container-1'));
        $this->dispatch(new ReleaseProjectDockerCommand('container-1'));

        $store = $this->dockerStores()->firstOrFail();

        $this->assertTrue($store->writer_id->isEmpty());
        $this->assertTrue($store->state->is(ProjectDockerState::Stopped));
    }

    public function test_another_container_lets_go_of_nothing(): void
    {
        $checkout = $this->checkoutOf($this->dockerWriter());

        $this->dispatch(new GrantProjectDockerCommand($checkout->project_id, $checkout->storage_id, 'container-1'));
        $this->dispatch(new ReleaseProjectDockerCommand('container-2'));

        $this->assertSame('container-1', $this->dockerStores()->firstOrFail()->writer_id->get());
    }
}
