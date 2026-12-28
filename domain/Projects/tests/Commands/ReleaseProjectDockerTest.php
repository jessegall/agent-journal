<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\ReleaseProjectDocker\ReleaseProjectDockerCommand;
use Domain\Projects\Data\ReleaseProjectDockerData;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Tests\Support\SeedsDockerWriters;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseProjectDockerCommand::class)]
final class ReleaseProjectDockerTest extends EngineTestCase
{
    use SeedsDockerWriters;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_holder_lets_go_and_the_store_keeps_its_data(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        $this->dispatch($this->grantOf($checkout, 'container-1', $agent));

        $this->dispatch(new ReleaseProjectDockerCommand(ReleaseProjectDockerData::new('container-1')));

        $store = $this->dockerStores()->firstOrFail();

        $this->assertTrue($store->writer_id->isEmpty());
        $this->assertTrue($store->status->is(ProjectDockerStatus::Stopped));
    }

    public function test_another_container_lets_go_of_nothing(): void
    {
        $agent = $this->dockerWriter();
        $checkout = $this->checkoutOf($agent);

        $this->dispatch($this->grantOf($checkout, 'container-1', $agent));

        $this->dispatch(new ReleaseProjectDockerCommand(ReleaseProjectDockerData::new('container-2')));

        $this->assertSame('container-1', $this->dockerStores()->firstOrFail()->writer_id->get());
    }
}
