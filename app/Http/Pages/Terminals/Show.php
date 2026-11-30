<?php

declare(strict_types=1);

namespace App\Http\Pages\Terminals;

use App\Http\Components\Page\RecipePage;
use App\Http\Pages\Terminals\ShowFields as TerminalPageDataFields;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Show extends RecipePage
{
    /**
     * @use Buildable<TerminalPageDataFields>
     */
    use Buildable;

    protected const string TITLE = 'Terminal';

    protected const string FIELDS = TerminalPageDataFields::class;
}
