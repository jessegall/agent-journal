<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Http\Requests\ProjectRequest;

/**
 * The project the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class ProjectReaderResolver implements PageResolver
{
    private const string FOLDER_LABEL = 'Folder';

    public function __construct(private ProjectRequest $request) {}

    /**
     * The project's reader.
     */
    public function resolve(): RecordReaderData
    {
        $project = $this->request->project();

        return RecordReaderData::titled("Project {$project->number}")
            ->withSubtitle($project->name)
            ->withField(self::FOLDER_LABEL, $project->folder);
    }
}
