<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Jobs;

use App\Engine\Sessions\Events\DriverImageBuildFailed;
use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Jobs\ObserveToolkitTarget;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ObserveToolkitTarget::class)]
final class ObserveToolkitTargetTest extends EngineTestCase
{
    public function test_a_driver_image_that_cannot_be_made_fails_the_starts_that_wait_for_it(): void
    {
        $this->dispatch(new ImportToolkitCatalogueCommand());

        Event::fake([DriverImageBuildFailed::class]);

        new ObserveToolkitTarget(['search@1'], 'claude')->failed(new RuntimeException('tar: broken'));

        Event::assertDispatched(
            DriverImageBuildFailed::class,
            static fn (DriverImageBuildFailed $failed): bool => (
                $failed->providerKey === 'claude' && $failed->output === 'tar: broken'
            ),
        );
    }
}
