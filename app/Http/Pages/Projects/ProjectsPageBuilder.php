<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Web\Creation\Contracts\PageBuilder;
use Illuminate\Http\Request;

final readonly class ProjectsPageBuilder implements PageBuilder
{
    public function __construct(private ProjectsIndex $layout) {}

    public function build(Request $visit): ProjectsPageData
    {
        return ProjectsPageData::build()
            ->shown($this->layout->of(
                $visit->string('shown')->toString(),
                max(1, $visit->integer('assignedPage', 1)),
                max(1, $visit->integer('otherPage', 1)),
            ))
            ->finish();
    }
}
