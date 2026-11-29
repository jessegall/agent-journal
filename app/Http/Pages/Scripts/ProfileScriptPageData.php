<?php

declare(strict_types=1);

namespace App\Http\Pages\Scripts;

use App\Web\Creation\Buildable;
use App\Web\Creation\LayoutPageData;

final class ProfileScriptPageData extends LayoutPageData
{
    /**
     * @use Buildable<ProfileScriptPageDataFields>
     */
    use Buildable;

    protected const string FIELDS = ProfileScriptPageDataFields::class;
}
