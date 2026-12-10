<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use Domain\Projects\Http\Layouts\ProjectsPageLayout;
use Illuminate\Http\Request;

/**
 * One project beside the list. Opening it changes nothing.
 */
final class ProjectShowPage extends ProjectsPageLayout
{
    protected function selectedKey(Request $request): string|null
    {
        return $this->projectId($request);
    }

    protected function props(Request $request): array
    {
        $project = $this->projects->findOrFail($this->projectId($request));

        return ['target' => $project->asResource()];
    }

    /**
     * The id of the project in the address.
     */
    private function projectId(Request $request): string
    {
        return (string) $request->route('project');
    }
}
