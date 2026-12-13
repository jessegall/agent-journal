<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;
use Domain\Projects\Enums\ProjectLinkStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLink;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Support\Number;

/**
 * A project as the reader beside its list shows it, built from the model.
 */
final class ProjectReaderData extends RecordReaderData
{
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
            ->withFieldWhenSet(__('projects.reader_link_line'), $line)
            ->withFieldWhenSet(__('projects.reader_linked_folder'), $linkedFolder);

        $reader = self::withFilesOf($project, $reader);

        $reader = self::withReportOf($project, $reader);

        foreach ($project->linkStatus() as $status) {
            $reader = $reader->withState($status->label(), $status->tone());
        }

        return $reader;
    }

    /**
     * The reader with a section of the folders and volumes that hold the project's files, when it has any.
     */
    private static function withFilesOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        $storages = $project->allStorages();

        if ($storages->isEmpty()) {
            return $reader;
        }

        $lines = $storages->map(self::lineOf(...))->values()->all();

        return $reader->withSection(__('projects.reader.files'), $lines);
    }

    /**
     * Where the storage is, with what the last inspection found of it and of its disk.
     */
    private static function lineOf(ProjectStorage $storage): ReaderLineData
    {
        $note = __('projects.reader.storage_note', [
            'status' => $storage->status->label(),
            'space' => self::spaceOf($storage),
        ]);

        return ReaderLineData::from(['text' => $storage->location, 'note' => $note]);
    }

    /**
     * The free space of the storage's disk in plain units, or that it is not known.
     */
    private static function spaceOf(ProjectStorage $storage): string
    {
        $isMeasured = $storage->free_bytes->isDefined() && $storage->total_bytes->isDefined();

        if (! $isMeasured) {
            return __('projects.reader.space_unknown');
        }

        return __('projects.reader.space', [
            'free' => Number::fileSize($storage->free_bytes->get()),
            'total' => Number::fileSize($storage->total_bytes->get()),
        ]);
    }

    /**
     * The reader with the machine, folder and journal a link script reported, while they wait for the owner.
     */
    private static function withReportOf(Project $project, RecordReaderData $reader): RecordReaderData
    {
        foreach ($project->findLink()->filter(self::isReported(...)) as $link) {
            return $reader
                ->withField(__('projects.reader.reported_machine'), $link->report_machine->getOrElse(''))
                ->withField(__('projects.reader.reported_folder'), $link->report_folder->getOrElse(''))
                ->withField(__('projects.reader.reported_journal'), url('/'));
        }

        return $reader;
    }

    /**
     * Whether the link holds a report that waits for the owner.
     */
    private static function isReported(ProjectLink $link): bool
    {
        return $link->status === ProjectLinkStatus::Reported;
    }
}
