<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Projects\Data\ProjectExport;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Data\FilePath;
use App\Support\Files\Enums\Place;
use Illuminate\Container\Attributes\Config;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The project folders the installation exports, read from its list as the updater's export step checked and bound
 * them; the journal never adds to it.
 */
final readonly class ProjectExportCatalogue
{
    public function __construct(
        private Files $files,
        #[Config('project-exports.list')]
        private string $list,
        #[Config('project-exports.daemon_root')]
        private string $daemonRoot,
    ) {}

    /**
     * @return list<ProjectExport>
     */
    public function all(): array
    {
        $list = FilePath::in(Place::Project, $this->list);

        if (! $this->files->exists($list)) {
            return [];
        }

        $lines = preg_split('/\R/', $this->files->read($list)) ?: [];
        $exports = [];

        foreach ($lines as $line) {
            if (preg_match('/^([a-z0-9][a-z0-9-]*) (\/.*)$/', trim($line), $parts) === 1) {
                $exports[] = new ProjectExport($parts[1], $parts[2], "{$this->daemonRoot}/{$parts[1]}");
            }
        }

        return $exports;
    }

    /**
     * @return Option<ProjectExport>
     */
    public function find(string $id): Option
    {
        foreach ($this->all() as $export) {
            if ($export->id === $id) {
                return Some::create($export);
            }
        }

        return None::create();
    }
}
