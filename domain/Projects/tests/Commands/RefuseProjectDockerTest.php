<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\RefuseProjectDocker\RefuseProjectDockerCommand;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Events\ProjectDockerChanged;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Override;

#[CommandTest(RefuseProjectDockerCommand::class)]
final class RefuseProjectDockerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_a_held_store_is_let_go_and_marked_refused(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        $this->dispatch($this->grantOf($checkout, 'container-1', $agent));
        $this->recordEvents();
        $this->dispatch(new RefuseProjectDockerCommand($checkout->project_id, $checkout->storage_id));

        $store = $this->dockerStores()->firstOrFail();

        $this->assertTrue($store->status->is(ProjectDockerStatus::Refused));
        $this->assertTrue($store->writer_id->isEmpty());
        $this->assertRaised(ProjectDockerChanged::class);
    }
}
