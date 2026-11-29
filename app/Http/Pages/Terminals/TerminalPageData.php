<?php

declare(strict_types=1);

namespace App\Http\Pages\Terminals;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class TerminalPageData extends LayoutPageData
{
    /**
     * @use Buildable<TerminalPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = TerminalPageDataFields::class;
}
