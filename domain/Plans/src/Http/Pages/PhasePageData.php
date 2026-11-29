<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class PhasePageData extends LayoutPageData
{
    /**
     * @use Buildable<PhasePageDataFields>
     */
    use Buildable;

    protected const string FIELDS = PhasePageDataFields::class;
}
