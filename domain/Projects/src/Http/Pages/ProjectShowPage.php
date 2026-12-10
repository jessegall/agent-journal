<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Optional;

/**
 * One project beside the list. Opening it changes nothing.
 */
final class ProjectShowPage extends ProjectsPageLayout
{
    private const string FOLDER_LABEL = 'Folder';

    protected function selectedKey(Request $request): string|null
    {
        return $this->projectId($request);
    }

    protected function reader(Request $request): Option
    {
        $project = $this->projects->findOrFail($this->projectId($request));
        $reader = RecordReaderData::from([
            'title' => "Project {$project->number}",
            'subtitle' => $project->name,
            'fields' => [ReaderFieldData::from(['label' => self::FOLDER_LABEL, 'value' => $project->folder])],
            'body' => Optional::create(),
            'sections' => [],
        ]);

        return Some::create($reader);
    }

    /**
     * The id of the project in the address.
     */
    private function projectId(Request $request): string
    {
        return (string) $request->route('project');
    }
}
