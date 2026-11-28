<?php

declare(strict_types=1);

namespace Tests\Unit\Files;

use App\Files\ManifestMount;
use App\Files\Values\RelativeWorkspacePath;
use Tests\TestCase;

/**
 * A volume mount may show one folder of its volume, and the host reads that folder as the mount record's subpath;
 * every other mount names no subpath.
 */
final class ManifestMountTest extends TestCase
{
    public function test_a_volume_folder_goes_on_the_wire_with_its_subpath_and_keeps_it_read_only_elsewhere(): void
    {
        $mount = ManifestMount::volumeFolder(
            'acme-project-1',
            RelativeWorkspacePath::ofRegistration('project'),
            '/workspace',
            true,
        );

        $this->assertSame(
            [
                ['type' => 'volume', 'target' => '/workspace', 'isWritable' => true, 'subpath' => 'project',
                    'source' => 'acme-project-1'],
                ['type' => 'volume', 'target' => '/source', 'isWritable' => false, 'subpath' => 'project',
                    'source' => 'acme-project-1'],
                ['type' => 'bind', 'target' => '/workspace', 'isWritable' => true, 'subpath' => null,
                    'source' => '/Users/owner/shop'],
            ],
            [
                $mount->protocolData()->toArray(),
                $mount->readOnlyAt('/source')->protocolData()->toArray(),
                ManifestMount::bind('/Users/owner/shop', '/workspace', true)->protocolData()->toArray(),
            ],
        );
    }
}
