<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use Domain\Integrations\Jobs\DeleteOldIntegrationChange;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteOldIntegrationChange::class)]
final class DeleteOldIntegrationChangeTest extends EngineTestCase
{
    use SeedsChanges;

    public function test_a_change_is_kept_for_a_day(): void
    {
        $this->preparedChange();

        $this->travel(23)->hours();

        $this->app->call([new DeleteOldIntegrationChange(), 'handle']);

        $this->assertSame(1, IntegrationChange::query()->count());

        $this->travel(2)->hours();

        $this->app->call([new DeleteOldIntegrationChange(), 'handle']);

        $this->assertSame(0, IntegrationChange::query()->count());
    }
}
