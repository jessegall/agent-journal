<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\GrantProjectDocker\GrantProjectDockerCommand;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Events\ProjectDockerChanged;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Override;

#[CommandTest(GrantProjectDockerCommand::class)]
final class GrantProjectDockerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_first_grant_makes_the_folders_store_and_the_next_container_takes_the_same_one(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        $this->recordEvents();

        $first = $this->dispatch($this->grantOf($checkout, 'container-1', $agent));
        $second = $this->dispatch($this->grantOf($checkout, 'container-2', $agent));

        $store = $this->dockerStores()->firstOrFail();

        $this->assertSame($first->id, $second->id);
        $this->assertSame('container-2', $store->writer_id->get());
        $this->assertTrue($store->status->is(ProjectDockerStatus::Running));
        $this->assertSame(1, $this->dockerStores()->count());
        $this->assertRaised(ProjectDockerChanged::class);
    }
}
