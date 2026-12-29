<?php

declare(strict_types=1);

namespace Tests\Install;

use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A folder the journal keeps something in stands on a volume, in Docker and in a cluster, or an update loses it.
 */
#[TestSubject('domain/Plugins/config/plugins.php')]
final class KeptFoldersStandOnVolumesTest extends EngineTestCase
{
    #[TestWith(['plugins.releases_folder'])]
    #[TestWith(['plugins.received_folder'])]
    #[TestWith(['filesystems.disks.uploads.root'])]
    #[TestWith(['filesystems.disks.texts.root'])]
    #[TestWith(['filesystems.disks.process-output.root'])]
    #[TestWith(['journal.accounts.root'])]
    public function test_the_app_and_the_job_workers_keep_the_folder_on_a_volume(string $key): void
    {
        // The application stands in /app in its image, wherever the tests run.
        $folder = str_replace(base_path(), '/app', (string) config($key));

        $this->assertNotSame('', $folder);

        $compose = Yaml::parseFile(base_path('compose.yaml'))['services'];

        foreach (['app', 'queue', 'checks'] as $service) {
            $this->assertOnVolume($folder, $this->namedMounts($compose[$service]['volumes']), "compose {$service}");
        }

        foreach (['journal.app', 'journal.worker'] as $template) {
            $this->assertOnVolume($folder, $this->chartMounts($template), "chart {$template}");
        }
    }

    /**
     * Fails unless one of the mounted folders is the folder or holds it.
     *
     * @param  string  $folder
     * @param  list<string>  $mounted
     * @param  string  $where
     */
    private function assertOnVolume(string $folder, array $mounted, string $where): void
    {
        $holding = array_filter($mounted, static fn (string $mount): bool => str_starts_with("{$folder}/", "{$mount}/"));

        $this->assertNotSame([], $holding, "{$folder} stands on no volume of {$where}.");
    }

    /**
     * Where the service mounts its named volumes.
     *
     * @param  list<string>  $volumes
     * @return list<string>
     */
    private function namedMounts(array $volumes): array
    {
        preg_match_all('~^[a-z][a-z-]*:(/[^:\n]+)~m', implode("\n", $volumes), $found);

        return $found[1];
    }

    /**
     * Where the template of the chart mounts folders of a volume.
     *
     * @return list<string>
     */
    private function chartMounts(string $template): array
    {
        $helpers = (string) file_get_contents(base_path('installer/helm/journal/templates/_helpers.tpl'));
        $block = explode('{{- define "', explode('{{- define "'.$template.'" -}}', $helpers)[1])[0];

        if (str_contains($block, 'include "journal.sharedFolders"')) {
            $block .= explode('{{- define "', explode('{{- define "journal.sharedFolders" -}}', $helpers)[1])[0];
        }

        preg_match_all('~name: (?:work|installation)-data.*?mountPath: (/(?:\{\{ \$path \}\}|[^,}{])+)~', $block, $mounts);
        preg_match_all('~range \$path := list ((?:"[^"]+" )+)~', $block, $lists);
        preg_match_all('~"([^"]+)"~', implode(' ', $lists[1]), $paths);

        $folders = [];

        foreach ($mounts[1] as $mount) {
            foreach (str_contains($mount, '$path') ? $paths[1] : [''] as $path) {
                $folders[] = str_replace('{{ $path }}', $path, $mount);
            }
        }

        return $folders;
    }
}
