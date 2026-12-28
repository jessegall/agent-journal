<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Engine\Options\Some;
use Domain\Projects\Commands\RecordProjectBundle\RecordProjectBundleCommand;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Enums\BundleSource;
use Domain\Terminals\Models\MachineAgent;

/**
 * Stores the snapshots a machine sends of its run.
 */
trait StoresSnapshots
{
    /**
     * Records a snapshot after the transfer checker verified the uploaded file.
     */
    private function storeSnapshot(MachineAgent $source): void
    {
        $projects = $this->domain(ProjectsApi::class);
        $bundle = $projects->openBundle(
            $source->project_id,
            $source->run_id,
            $source->run_id,
            'journal/snapshot-fixture',
            BundleSource::Snapshot,
        );

        $manifest = BundleManifestData::from(['bytes' => 3, 'digest' => hash('sha256', 'git')]);
        $packed = new Some(new PackedBundle(str_repeat('1', 40), $manifest));
        $this->dispatch(new RecordProjectBundleCommand($source->project_id, $bundle->id, $packed));
    }
}
