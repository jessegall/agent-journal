<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use App\Deprecated\Installation\ComposeBudget;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[OverTheWire]
final class ComposeBudgetTest extends TestCase
{
    use RefreshHookDatabase;
    use UsesTemporaryRootFolders;

    public function test_the_compose_file_divides_the_journal_budget_between_services(): void
    {
        $this->journal->owner();
        $folder = $this->useTemporaryFolderFor(RootFolder::Project);

        $this->app->make(ComposeBudget::class)->write();

        $json = (string) file_get_contents($folder.'/storage/installation/resources/compose.json');
        $configuration = json_decode(
            $json,
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $services = $configuration['services'];
        $this->assertArrayHasKey('app', $services);
        $this->assertArrayHasKey('queue', $services);
        $this->assertArrayHasKey('postgres', $services);
        $this->assertArrayNotHasKey('agent-docker', $services);
        $this->assertEqualsWithDelta(4, array_sum(array_column($services, 'cpus')), 0.00002);
        $this->assertEqualsWithDelta(8_000_000_000, array_sum(array_column($services, 'mem_limit')), 11);
    }
}
