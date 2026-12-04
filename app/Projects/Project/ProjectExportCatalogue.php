<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Projects\Dtos\ProjectExport;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Place;
use Illuminate\Container\Attributes\Config;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The project folders of the machine: those the owner asked for, which the updater binds into the agent daemon on its
 * next round, and those it bound, read from the list it wrote once its export step checked them.
 */
final readonly class ProjectExportCatalogue
{
    public function __construct(
        private Files $files,
        #[Config('project-exports.list')]
        private string $list,
        #[Config('project-exports.asked')]
        private string $asked,
        #[Config('project-exports.refusal')]
        private string $refusal,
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
        $asked = $this->exportsIn($this->asked);
        $waiting = array_filter($asked, $this->isUnbound(...));

        return array_values($waiting);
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

    /**
     * Why the updater refused the asked list the last time it read it.
     *
     * @return Option<string>
     */
    public function refusal(): Option
    {
        return $this->files->readWhenPresent(FilePath::in(Place::Project, $this->refusal));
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

        $known = [
            ...$this->exportsIn($this->asked),
            ...$this->all(),
        ];

        $taken = [
            ...array_map(fn (ProjectExport $export) => $export->id, $known),
            ...$this->managedIds(),
        ];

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
    public function ask(string $id, string $hostPath): void
    {
        $asked = array_map(fn (ProjectExport $export) => $export->id, $this->exportsIn($this->asked));

        if (in_array($id, $asked, true)) {
            throw ProjectFolderRefused::exportAsked($id);
        }

        foreach ([
            ...$this->exportsIn($this->asked),
            ...$this->all(),
        ] as $known) {
            if ($known->hostPath === $hostPath) {
                throw ProjectFolderRefused::folderLinked($known->id);
            }
        }

        $this->files->append(FilePath::in(Place::Project, $this->asked), "{$id} {$hostPath}\n");
    }

    /**
     * The ids of the folders the journal manages itself, asked for or made.
     *
     * @return list<string>
     */
    private function managedIds(): array
    {
        $file = FilePath::in(Place::Project, $this->managed);
        $lines = explode("\n", $this->files->readWhenPresent($file)->getOrElse(''));

        return array_values(array_filter($lines, fn (string $line) => $line !== ''));
    }

    /**
     * Asks for an empty folder the journal manages itself under an id, which the updater makes and binds on its next
     * round; an id asked for before is not asked again.
     */
    public function askManaged(string $id): void
    {
        if (in_array($id, $this->managedIds(), true)) {
            return;
        }

        $this->files->append(FilePath::in(Place::Project, $this->managed), "{$id}\n");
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
        $list = FilePath::in(Place::Project, $path);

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
}
