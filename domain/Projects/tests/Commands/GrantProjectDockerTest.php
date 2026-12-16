<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Enums\ProjectDockerState;
use Domain\Projects\Events\ProjectDockerChanged;
use Domain\Projects\Tests\Support\SeedsDockerWriters;

#[CommandTest(GrantProjectDockerCommand::class)]
final class GrantProjectDockerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_first_grant_makes_the_folders_store_and_the_next_container_takes_the_same_one(): void
    {
        $checkout = $this->checkoutOf($this->dockerWriter());

        $this->recordEvents();

        $first = $this->dispatch(new GrantProjectDockerCommand($checkout->project_id, $checkout->storage_id, 'container-1'));
        $second = $this->dispatch(new GrantProjectDockerCommand($checkout->project_id, $checkout->storage_id, 'container-2'));

        $store = $this->dockerStores()->firstOrFail();

        $this->assertSame($first->id, $second->id);
        $this->assertSame('container-2', $store->writer_id->get());
        $this->assertTrue($store->state->is(ProjectDockerState::Starting));
        $this->assertSame(1, $this->dockerStores()->count());
        $this->assertRaised(ProjectDockerChanged::class);
    }
}
