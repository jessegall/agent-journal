<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Project;

use App\Deprecated\Projects\Dtos\ProjectExport;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The project folders of the machine: those the owner asked for, which the updater binds into the agent daemon on its
 * next round, and those it bound, read from the list it wrote once its export step checked them.
 *
 * @deprecated
 */
final readonly class ProjectExportCatalogue
{
    public function __construct(
        private FileService $files,
        #[Config('project-exports.list')]
        private string $list,
        #[Config('project-exports.asked')]
        private string $requested,
        #[Config('project-exports.managed')]
        private string $managed,
        #[Config('project-exports.daemon_root')]
        private string $daemonRoot,
    ) {}

    /**
     * The folders the agent daemon holds.
     *
     * @return list<ProjectExport>
     */
    public function all(): array
    {
        return $this->exportsIn($this->list);
    }

    /**
     * The folders the owner asked for that the updater has not bound yet.
     *
     * @return list<ProjectExport>
     */
    public function waiting(): array
    {
        $requested = $this->exportsIn($this->requested);
        $waiting = array_filter($requested, $this->isUnbound(...));

        return array_values($waiting);
    }

    /**
     * @return Option<ProjectExport>
     */
    public function find(string $id): Option
    {
        foreach ($this->all() as $export) {
            if ($this->hasExportId($export, $id)) {
                return Some::create($export);
            }
        }

        return None::create();
    }

    /**
     * The id a folder at the path takes: its name in lowercase letters, digits and dashes, with a number added when
     * another folder already has it, or folder when its name gives none.
     */
    public function freeIdFor(string $hostPath): string
    {
        $name = strtolower(basename($hostPath));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $name), '-');
        $base = substr($slug === '' ? 'folder' : $slug, 0, 60);

        $taken = $this->takenIds();

        $id = $base;

        for ($number = 2; in_array($id, $taken, true); $number++) {
            $id = "{$base}-{$number}";
        }

        return $id;
    }

    /**
     * Asks for a folder of the machine under an id, for the updater to bind on its next round.
     *
     * @throws ProjectFolderRefused
     */
    public function request(string $id, string $hostPath): void
    {
        $requested = array_map(fn (ProjectExport $export) => $export->id, $this->exportsIn($this->requested));

        if ($this->isRequestedProject($id, $requested)) {
            throw ProjectFolderRefused::exportRequested($id);
        }

        foreach ($this->knownExports() as $known) {
            if ($this->hasHostPath($known, $hostPath)) {
                throw ProjectFolderRefused::folderLinked($known->id);
            }
        }

        $this->files->append(FilePath::in(RootFolder::Project, $this->requested), "{$id} {$hostPath}\n");
    }

    /**
     * The ids of the folders the journal manages itself, asked for or made.
     *
     * @return list<string>
     */
    private function managedIds(): array
    {
        $file = FilePath::in(RootFolder::Project, $this->managed);
        $lines = explode("\n", $this->files->readWhenPresent($file)->getOrElse(''));

        return array_values(array_filter($lines, fn (string $line) => $line !== ''));
    }

    /**
     * Asks for an empty folder the journal manages itself under an id, which the updater makes and binds on its next
     * round; an id asked for before is not asked again.
     */
    public function requestManaged(string $id): void
    {
        if ($this->isManagedProject($id)) {
            return;
        }

        $this->files->append(FilePath::in(RootFolder::Project, $this->managed), "{$id}\n");
    }

    /**
     * Whether the agent daemon holds no folder of the export's id yet.
     */
    private function isUnbound(ProjectExport $export): bool
    {
        return $this->find($export->id)->isEmpty();
    }

    /**
     * @return list<ProjectExport>
     */
    private function exportsIn(string $path): array
    {
        $list = FilePath::in(RootFolder::Project, $path);

        if (! $this->files->exists($list)) {
            return [];
        }

        $lines = preg_split('/\R/', $this->files->read($list)) ?: [];
        $exports = [];

        foreach ($lines as $line) {
            $hasExport = preg_match('/^([a-z0-9][a-z0-9-]*) (\/.*)$/', trim($line), $pieces) === 1;

            if ($hasExport) {
                $exports[] = new ProjectExport($pieces[1], $pieces[2], "{$this->daemonRoot}/{$pieces[1]}");
            }
        }

        return $exports;
    }

    private function hasHostPath(ProjectExport $export, string $path): bool
    {
        return $export->hostPath === $path;
    }

    /** @return list<ProjectExport> */
    private function knownExports(): array
    {
        $requested = $this->exportsIn($this->requested);
        $configured = $this->all();

        return [
            ...$requested,
            ...$configured,
        ];
    }

    /** @return list<string> */
    private function takenIds(): array
    {
        $exports = $this->knownExports();
        $known = array_map(fn (ProjectExport $export) => $export->id, $exports);
        $managed = $this->managedIds();

        return [
            ...$known,
            ...$managed,
        ];
    }

    /** @param  array<array-key, mixed>  $requested */
    private function isRequestedProject(string $id, array $requested): bool
    {
        return in_array($id, $requested, true);
    }

    private function isManagedProject(string $id): bool
    {
        return in_array($id, $this->managedIds(), true);
    }

    private function hasExportId(ProjectExport $export, string $id): bool
    {
        return $export->id === $id;
    }
}
