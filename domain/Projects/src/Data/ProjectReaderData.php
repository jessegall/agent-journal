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

    private const string READER_LINK_LINE = 'Run in your folder';

    private const string READER_LINKED_FOLDER = 'Linked folder';

    /**
     * The project with its folder, and the line that links a folder of the user's machine while its link waits, or the
     * folder it is linked to.
     */
    public static function fromProject(Project $project): RecordReaderData
    {
        $line = $project->linkCommand();
        $linkedFolder = $project->linkedFolder();

        $reader = self::titled($project->name)
            ->withMeta("Project {$project->number}")
            ->withField(self::READER_FOLDER, $project->folder)
            ->withFieldWhenSet(self::READER_LINK_LINE, $line)
            ->withFieldWhenSet(self::READER_LINKED_FOLDER, $linkedFolder);

        foreach ($project->linkStatus() as $status) {
            $reader = $reader->withState($status->label(), $status->tone());
        }

        return $reader;
    }
}
