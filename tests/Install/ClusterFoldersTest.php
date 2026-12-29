<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('installer/helm/journal/templates/app.yaml')]
final class ClusterFoldersTest extends EngineTestCase
{
    public function test_the_app_makes_the_folder_the_hooks_only_read_as_an_update_starts_both_before_the_runtime(): void
    {
        $files = new Filesystem();
        $hooks = $files->get(base_path('installer/helm/journal/templates/hooks.yaml'));
        $app = $files->get(base_path('installer/helm/journal/templates/app.yaml'));

        preg_match_all('/name: work-data, subPath: ([\w\/-]+),/', $hooks, $folders);

        $this->assertNotSame([], $folders[1]);

        foreach ($folders[1] as $folder) {
            $this->assertStringContainsString("command: [\"mkdir\", \"-p\", \"/work/{$folder}\"]", $app);
        }
    }
}
