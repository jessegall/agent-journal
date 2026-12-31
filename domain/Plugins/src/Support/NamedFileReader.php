<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Projects\PrivatePathRule;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

/**
 * Reads the files of a project an agent names for a tool of a plugin, from the copy the newest check of that plugin read.
 * So a tool sees exactly the code that was judged, wherever the agent works, and nothing else of the project.
 */
final readonly class NamedFileReader
{
    private const int FILES_LIMIT = 5;

    private const int BYTES_LIMIT = 204_800;

    /**
     * The field of a place that holds the path of its file.
     */
    private const string PATH_FIELD = 'file';

    /**
     * The files that say how a project is set up, which come along when it has them.
     */
    private const array SETUP_FILES = ['composer.json', 'package.json', 'pyproject.toml', 'go.mod'];

    public function __construct(
        private SnapshotFileReader $snapshots,
        private PrivatePathRule $private,
        private ProjectsApi $projects,
    ) {}

    /**
     * What the project of the plugin goes by: its repository with the owner, its name, and the folder it is linked to.
     *
     * @param  ProjectPlugin  $plugin
     * @return list<string>
     */
    public function projectNamesOf(ProjectPlugin $plugin): array
    {
        $names = [];

        $filters = ProjectFilters::all()->only($plugin->project_id)->withConnection()->withRepository();

        foreach ($this->projects->findMany($filters) as $project) {
            $repository = $project->repositoryAddress()
                ->flatMap(RepositoryAddress::read(...))
                ->map(static fn (RepositoryAddress $address): string => $address->fullName());

            $names = [...$repository, $project->name, ...$project->linkedFolder()->map(basename(...))];
        }

        return array_values(array_unique($names));
    }

    /**
     * The texts of the files the agent named in the field of the tool, with those of the project's set-up and the settings
     * of the plugin, by path; none for a tool that reads no files.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public function filesFor(ProjectPlugin $plugin, PluginToolDescription $tool, array $input): array
    {
        foreach ($tool->filesField as $field) {
            $paths = $this->pathsIn($input[$field] ?? []);
            $settings = PluginManifest::of($plugin->release->manifest)->settingsFile();
            $wanted = array_values(array_unique([...$paths, ...self::SETUP_FILES, ...$settings]));
            $texts = $this->snapshots->textsOf(self::newestRunOf($plugin), $wanted, self::BYTES_LIMIT);

            foreach ($paths as $path) {
                if (! isset($texts[$path])) {
                    throw PluginRefused::namedFile($path);
                }
            }

            return $texts;
        }

        return [];
    }

    /**
     * The paths among what the agent gave, each a text or the file of a place; refused when there are too many, or for a
     * path no tool gets.
     *
     * @param  mixed  $given
     * @return list<string>
     */
    private function pathsIn(mixed $given): array
    {
        $paths = [];

        $places = is_array($given) ? $given : [];

        foreach ($places as $place) {
            $path = is_array($place) ? ($place[self::PATH_FIELD] ?? null) : $place;

            if (is_string($path)) {
                $paths[] = $path;
            }
        }

        $paths = array_values(array_unique($paths));

        if (count($paths) > self::FILES_LIMIT) {
            throw PluginRefused::tooManyNamedFiles(self::FILES_LIMIT);
        }

        foreach ($paths as $path) {
            if (preg_match('/[\x00-\x1f]/', $path) === 1 || $this->private->matches($path)) {
                throw PluginRefused::namedFile($path);
            }
        }

        return $paths;
    }

    /**
     * The newest check of the plugin on its project that left a copy; refused when there is none.
     */
    private static function newestRunOf(ProjectPlugin $plugin): PluginCheckRun
    {
        return $plugin->root->checkRuns()
            ->newestOfProject($plugin->project_id)
            ->whereNotNull('snapshot_folder')
            ->option()
            ->getOrThrow(PluginRefused::nothingChecked());
    }
}
