<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('installer/helm/journal/values.yaml')]
final class ClusterResourcesTest extends EngineTestCase
{
    /**
     * What one core gives, without the 200 that k3s sets aside for itself.
     */
    private const int FREE_ON_ONE_CORE = 800;

    /**
     * An update runs the new app beside the first, and the pod with the agents has one as well.
     */
    private const int APPS_DURING_UPDATE = 3;

    private const int CORE_WORKERS = 2;

    public function test_an_update_fits_on_a_server_with_one_core(): void
    {
        $requested = array_map(
            static fn (array $container): int => (int) $container['requests']['cpu'],
            Yaml::parseFile(base_path('installer/helm/journal/values.yaml'))['resources'],
        );

        // One of them, for long work, has an amount of its own.
        $workers = count(File::json(base_path('installer/helm/journal/workers.json'))) - 1;

        $extra = $requested['app'] * (self::APPS_DURING_UPDATE - 1)
            + $requested['worker'] * ($workers - 1)
            + $requested['coreWorker'] * (self::CORE_WORKERS - 1);

        $this->assertLessThanOrEqual(self::FREE_ON_ONE_CORE, array_sum($requested) + $extra);
    }
}
