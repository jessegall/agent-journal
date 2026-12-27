<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use Domain\Projects\Commands\ReceiveBundlePart\ReceiveBundlePartCommand;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Tests\Support\SeedsBundles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReceiveBundlePartCommand::class)]
final class ReceiveBundlePartTest extends EngineTestCase
{
    use SeedsBundles;

    public function test_a_part_cannot_change_the_first_accepted_manifest(): void
    {
        $bundle = $this->branchBundle();

        $this->receiveBundle($bundle, 'one', false);

        $bytes = 'two';
        $digest = hash('sha256', $bytes);
        $manifest = BundleManifestData::validateAndCreate(['bytes' => strlen($bytes), 'digest' => $digest]);
        $command = new ReceiveBundlePartCommand($bundle->projectId, $bundle->id, $bundle->sourceRunId, $manifest, 0, $digest, $bytes);

        $this->assertFalse($this->dispatch($command));
    }
}
