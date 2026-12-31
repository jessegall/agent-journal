<?php

declare(strict_types=1);

namespace Domain\Code\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Dto\FilesPlace;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The project whose files the editor shows.
 */
#[TypeScript]
final class CodeProjectData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $name
     * @param  Option<string>  $branch  the branch of the files that are shown
     * @param  string  $filesKey  what names those files, another one for each copy
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly Option $branch,
        public readonly string $filesKey,
    ) {}

    /**
     * The project as the editor shows it, with the files of the place.
     */
    public static function at(ProjectContract $project, FilesPlace $place): self
    {
        $branch = $place->agentActorId->isDefined() ? $place->branch : $project->branch;

        return new self($project->id, $project->name, $branch, $place->key());
    }
}
