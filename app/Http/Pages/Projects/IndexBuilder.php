<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Http\Pages\Projects\Index as ProjectsPageData;
use App\Web\Creation\SurfaceContext;

use App\Web\Creation\Contracts\ContextPageBuilder;

final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(private ProjectsIndex $layout) {}

    public function build(SurfaceContext $context): ProjectsPageData
    {
        $visit = $context->visit();

        return ProjectsPageData::build()
            ->shown($this->layout->of(
                $visit->string('shown')->toString(),
                max(1, $visit->integer('assignedPage', 1)),
                max(1, $visit->integer('otherPage', 1)),
            ))
            ->finish();
    }
}
