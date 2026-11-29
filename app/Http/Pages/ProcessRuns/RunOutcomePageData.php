<?php

declare(strict_types=1);

namespace App\Http\Pages\ProcessRuns;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class RunOutcomePageData extends LayoutPageData
{
    /**
     * @use Buildable<RunOutcomePageDataFields>
     */
    use Buildable;

    protected const string FIELDS = RunOutcomePageDataFields::class;
}
