<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Attributes\Config;

/**
 * Reads which copy of a project a folder on a machine lies in, each at <branch>/<project> in the folder of the copies.
 */
final readonly class ProjectCopyReader
{
    /**
     * @param  string  $copiesFolder  from the home folder of the machine
     */
    public function __construct(
        #[Config('journal.copies_folder')]
        private string $copiesFolder,
    ) {}

    /**
     * The copy the folder is or lies in; none outside the copies.
     *
     * @param  string  $folder
     * @return Option<string>
     */
    public function copyAround(string $folder): Option
    {
        $copies = "/{$this->copiesFolder}/";

        if (! str_contains($folder, $copies)) {
            return new None();
        }

        [$home, $rest] = explode($copies, $folder, 2);
        $folders = explode('/', $rest);
        $branchAndProject = array_slice($folders, 0, 2);

        if (count($branchAndProject) !== 2) {
            return new None();
        }

        $copy = $home.$copies.implode('/', $branchAndProject);

        return new Some($copy);
    }
}
