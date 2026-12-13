<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Http\Data\RecordReaderData;
use Domain\Projects\Models\Project;

/**
 * A project as the reader beside its list shows it, built from the model.
 */
final class ProjectReaderData extends RecordReaderData
{
    private const string READER_FOLDER = 'Folder';

    /**
     * The project with its folder, and the line that links a folder of the user's machine while its link waits, or the
     * folder it is linked to.
     */
    public static function fromProject(Project $project): RecordReaderData
    {
        $line = $project->linkCommand();
        $linkedFolder = $project->linkedFolder();

        $reader = self::titled($project->name)
            ->withMeta(__('projects.from_project.with_meta', ['number' => $project->number]))
            ->withField(self::READER_FOLDER, $project->folder)
            ->withFieldWhenSet(__('projects.reader_link_line'), $line)
            ->withFieldWhenSet(__('projects.reader_linked_folder'), $linkedFolder);

        foreach ($project->linkStatus() as $status) {
            $reader = $reader->withState($status->label(), $status->tone());
        }

        return $reader;
    }
}
