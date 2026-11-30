<?php

declare(strict_types=1);

namespace App\Http\Pages\Home;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Home\ShowFields as HomePageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Creation\Buildable;

#[TypeScript]
final class Show extends RecipePage
{
    /**
     * @use Buildable<HomePageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Home';

    protected const string FIELDS = HomePageDataFields::class;
}
